<?php
/**
 * Appraisal Setup — Cycles + Templates + Settings (inlined; no parts/).
 * PHP 7.4.33 compatible.
 */
if (!function_exists('hrms_asu_e')) {
    function hrms_asu_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
}
$ws = isset($appraisal_workspace) && is_array($appraisal_workspace) ? $appraisal_workspace : array();
$tabs = isset($ws['tabs']) && is_array($ws['tabs']) ? $ws['tabs'] : array();
$active = (string) ($ws['active_tab'] ?? 'cycles');
$allowed = array();
foreach ($tabs as $t) { if (!empty($t['id'])) { $allowed[(string) $t['id']] = true; } }
if (empty($allowed)) { $allowed = array('cycles' => true, 'templates' => true, 'settings' => true); }
if ($active === '' || empty($allowed[$active])) { $keys = array_keys($allowed); $active = (string) $keys[0]; }
$workspace_embed = true;
$labels = array('cycles' => 'Cycles', 'templates' => 'Templates', 'settings' => 'Rules & Settings');
$icons = array('cycles' => 'calendar-range', 'templates' => 'layout-template', 'settings' => 'settings-2');
$asuPermissions = is_array($permissions ?? null) ? $permissions : array();
$asuCanManageTemplates = in_array('*', $asuPermissions, true)
    || in_array('appraisals.templates.manage', $asuPermissions, true)
    || in_array('appraisals.manage', $asuPermissions, true);
?>
<section class="erp-page appraisal-setup-page" data-asu-page data-asu-active="<?= hrms_asu_e($active); ?>" data-asu-route="appraisal-setup">
<style>
.appraisal-setup-page{gap:.875rem;overflow-x:clip;max-width:1440px;margin:0 auto}
.appraisal-setup-page *{min-width:0;box-sizing:border-box}
.appraisal-setup-page .asu-hero{align-items:center;padding:1rem 1.125rem}
.appraisal-setup-page .asu-hero-copy{display:flex;align-items:flex-start;gap:.75rem;min-width:0}
.appraisal-setup-page .asu-icon{width:2.25rem;height:2.25rem;border-radius:8px;display:grid;place-items:center;color:var(--ems-purple);background:var(--ems-purple-soft);flex:0 0 auto}
.appraisal-setup-page .asu-title-row{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.appraisal-setup-page .asu-context{min-height:1.5rem;padding:0 .5rem;border-radius:5px;background:var(--ems-surface-soft);color:var(--ems-muted);display:inline-flex;align-items:center;font-size:.7rem;font-weight:600}
.appraisal-setup-page .asu-hero-actions{display:flex;justify-content:flex-end;align-items:center;gap:.45rem;flex-wrap:wrap}
.appraisal-setup-page .asu-tabs{display:flex;flex-wrap:wrap;gap:4px;padding:4px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-setup-page .asu-tab{min-height:35px;padding:0 12px;border:0;border-radius:6px;background:transparent;color:var(--ems-muted);font-size:.8125rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem}
.appraisal-setup-page .asu-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-text-deep)}
.appraisal-setup-page .asu-tab.is-active{background:var(--ems-primary-gradient);color:var(--ems-surface)}
.appraisal-setup-page .asu-body>.erp-page{gap:.75rem;max-width:none;margin:0;padding:0}
.appraisal-setup-page .asu-body>.erp-page>.erp-page-hero{display:none!important}
.appraisal-setup-page .asu-body .asv-nav{display:none!important}
.appraisal-setup-page .asu-body .ac-kpi-grid,
.appraisal-setup-page .asu-body .aft-kpi-grid,
.appraisal-setup-page .asu-body .asv-kpi-grid{display:none!important}
.appraisal-setup-page .asu-body .erp-toolbar{box-shadow:none}
.appraisal-setup-page .asu-body .erp-card{box-shadow:var(--ems-shadow-card)}
@media(max-width:860px){.appraisal-setup-page .asu-hero{align-items:flex-start;flex-direction:column}.appraisal-setup-page .asu-hero-actions{width:100%;justify-content:flex-start}.appraisal-setup-page .asu-hero-actions .erp-btn{flex:1 1 auto}}
@media(max-width:640px){.appraisal-setup-page .asu-tabs{display:grid;grid-template-columns:1fr}.appraisal-setup-page .asu-tab{width:100%;justify-content:flex-start}}
</style>
<header class="erp-page-hero asu-hero">
    <div class="asu-hero-copy">
        <span class="asu-icon"><i data-lucide="sliders-horizontal"></i></span>
        <div>
            <span class="erp-page-eyebrow">Appraisal configuration</span>
            <div class="asu-title-row">
                <h2 class="erp-page-title">Appraisal Setup</h2>
                <span class="asu-context"><?= hrms_asu_e($labels[$active] ?? 'Setup'); ?></span>
            </div>
            <p class="erp-page-desc"><?php if ($active === 'cycles'): ?>Create review cycles, confirm every reviewer, validate scoring, and control publication readiness.<?php elseif ($active === 'templates'): ?>Design reusable appraisal forms, questions, KRA libraries, applicability, and immutable versions.<?php else: ?>Set brand-wide appraisal policy defaults through a focused workflow for participation, scoring, attendance, reviews, and published results.<?php endif; ?></p>
        </div>
    </div>
    <div class="asu-hero-actions">
        <?php if ($active === 'cycles'): ?>
            <button type="button" class="erp-btn" data-asu-proxy="[data-ac-reload]"><i data-lucide="refresh-cw"></i> Reload</button>
            <button type="button" class="erp-btn primary" data-asu-proxy="[data-ac-new]"><i data-lucide="plus"></i> Create Cycle</button>
        <?php elseif ($active === 'templates'): ?>
            <button type="button" class="erp-btn" data-asu-proxy="[data-aft-reload]"><i data-lucide="refresh-cw"></i> Reload</button>
            <?php if ($asuCanManageTemplates): ?>
            <button type="button" class="erp-btn primary" data-asu-action="aft-new-template"><i data-lucide="plus"></i> New Template</button>
            <?php endif; ?>
        <?php else: ?>
            <button type="button" class="erp-btn primary" data-asu-proxy="[data-asv-save]"><i data-lucide="save"></i> Save Policy Changes</button>
        <?php endif; ?>
    </div>
</header>
<?php if (count($allowed) > 1): ?>
<nav class="asu-tabs" role="tablist" aria-label="Appraisal Setup sections">
<?php foreach ($allowed as $tid => $_on): ?>
<button type="button" class="asu-tab<?= $active === $tid ? ' is-active' : ''; ?>" data-ws-switch-tab="<?= hrms_asu_e($tid); ?>"><i data-lucide="<?= hrms_asu_e($icons[$tid] ?? 'circle'); ?>"></i> <?= hrms_asu_e($labels[$tid] ?? $tid); ?></button>
<?php endforeach; ?>
</nav>
<?php endif; ?><div class="asu-body">
<?php if ($active === 'settings'): ?>
<?php
/**
 * HRMS Appraisals — Settings v2
 * Enterprise rulebook for appraisal workflow depth.
 * PHP 7.4.33 compatible.
 */
if (!function_exists('hrms_ap_e')) {
    function hrms_ap_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$appraisalPage = isset($appraisal_page) && is_array($appraisal_page) ? $appraisal_page : array();
$nav = isset($appraisalPage['nav']) && is_array($appraisalPage['nav']) ? $appraisalPage['nav'] : array();
$cards = isset($appraisalPage['cards']) && is_array($appraisalPage['cards']) ? $appraisalPage['cards'] : array();
$dbStatus = isset($appraisalPage['db_status']) && is_array($appraisalPage['db_status']) ? $appraisalPage['db_status'] : array();
$schemaReady = !empty($dbStatus['schema_ready']);
$missingTables = isset($dbStatus['missing_tables']) && is_array($dbStatus['missing_tables']) ? $dbStatus['missing_tables'] : array();
$settings = isset($appraisal_settings) && is_array($appraisal_settings) ? $appraisal_settings : array();
$canManage = !empty($appraisal_settings_can_manage) || !empty($appraisalPage['can_manage']);
$endpoints = isset($appraisalPage['endpoints']) && is_array($appraisalPage['endpoints']) ? $appraisalPage['endpoints'] : array();
$settingsBaseUrl = rtrim(site_url(), '/');
$endpoints = array_merge($endpoints, array(
    'configuration_data' => $settingsBaseUrl . '/hrms/admin/appraisals/configuration-data',
    'rating_scale_save' => $settingsBaseUrl . '/hrms/admin/appraisals/rating-scales/save',
    'rating_scale_clone' => $settingsBaseUrl . '/hrms/admin/appraisals/rating-scales/clone',
    'weight_profile_save' => $settingsBaseUrl . '/hrms/admin/appraisals/weight-profiles/save',
    'weight_profile_clone' => $settingsBaseUrl . '/hrms/admin/appraisals/weight-profiles/clone',
));
$route = (string) ($appraisalPage['route'] ?? 'appraisal-settings');
$title = (string) ($appraisalPage['title'] ?? 'Appraisal Settings');
$description = (string) ($appraisalPage['description'] ?? 'Configure appraisal workflow rules.');
$boot = array(
    'settings' => $settings,
    'schema_ready' => $schemaReady,
    'can_manage' => $canManage,
    'endpoints' => $endpoints,
    'auth_query' => isset($hrms_auth_query) ? (string) $hrms_auth_query : '',
);
?>
<section class="erp-page appraisal-settings-v2-page" data-appraisal-settings-page data-route="<?= hrms_ap_e($route); ?>">
    <style>
        .appraisal-settings-v2-page {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            min-width: 0;
            overflow-x: hidden;
            color: var(--ems-text);
            font-family: "Outfit", var(--ems-font, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
        }
        .appraisal-settings-v2-page *,
        .appraisal-settings-v2-page *::before,
        .appraisal-settings-v2-page *::after { box-sizing: border-box; }
        .appraisal-settings-v2-page i[data-lucide],
        .appraisal-settings-v2-page svg { width: 16px; height: 16px; stroke-width: 2.1; flex: 0 0 auto; }
        .asv-nav {
            display: flex;
            gap: 6px;
            padding: 6px;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            overflow-x: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }
        .asv-nav::-webkit-scrollbar { height: 5px; }
        .asv-nav::-webkit-scrollbar-thumb { border-radius: 8px; background: var(--ems-border-control-hover); }
        .asv-nav a {
            min-height: 34px;
            padding: 0 11px;
            display: inline-flex;
            align-items: center;
            border-radius: 6px;
            color: var(--ems-muted);
            text-decoration: none;
            white-space: nowrap;
            font-size: 13px;
            font-weight: 600;
        }
        .asv-nav a:hover { color: var(--ems-primary); background: var(--ems-control-hover-bg); }
        .asv-nav a.is-active { color: var(--ems-surface); background: var(--ems-primary-gradient); }
        .asv-actions { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }
        .asv-btn {
            min-height: 38px;
            padding: 0 13px;
            border: 1px solid var(--ems-border-control);
            border-radius: 6px;
            background: var(--ems-control-bg);
            color: var(--ems-text-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        .asv-btn:hover { background: var(--ems-control-hover-bg); }
        .asv-btn.primary { border-color: transparent; color: var(--ems-surface); background: var(--ems-primary-gradient); box-shadow: var(--ems-shadow-card); }
        .asv-btn.danger { color: var(--ems-red); background: var(--ems-red-soft); border-color: transparent; }
        .asv-btn:disabled { opacity: .65; cursor: not-allowed; }
        .asv-chip {
            min-height: 24px;
            padding: 0 8px;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--ems-blue);
            background: var(--ems-blue-soft);
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .asv-chip.green { color: var(--ems-green); background: var(--ems-green-soft); }
        .asv-chip.orange { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .asv-chip.purple { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .asv-chip.red { color: var(--ems-red); background: var(--ems-red-soft); }
        .asv-alert {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 12px 14px;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            color: var(--ems-text);
            font-size: 13px;
            line-height: 1.5;
        }
        .asv-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            align-items: stretch;
        }
        @media (min-width: 1560px) {
            .asv-kpi-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        }
        .asv-kpi {
            min-width: 0;
            min-height: 112px;
            padding: 14px 14px;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            display: grid;
            grid-template-columns: minmax(0, 1fr) 36px;
            gap: 12px;
            align-items: start;
        }
        .asv-kpi > div:first-child { min-width: 0; display: grid; gap: 5px; align-content: start; }
        .asv-kpi span { color: var(--ems-muted); font-size: 11px; line-height: 1.15; font-weight:600; letter-spacing: .04em; text-transform: uppercase; overflow-wrap: anywhere; }
        .asv-kpi strong { display: block; color: var(--ems-text-deep); font-size: 24px; line-height: 1.05; font-weight:600; letter-spacing: -.03em; overflow-wrap: anywhere; }
        .asv-kpi small { display: block; color: var(--ems-muted-2); font-size: 12px; font-weight: 500; line-height: 1.35; overflow-wrap: anywhere; }
        .asv-kpi-icon { width: 36px; height: 36px; border-radius: 8px; display: grid; place-items: center; color: var(--ems-blue); background: var(--ems-blue-soft); }
        .asv-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
            align-items: start;
        }
        .asv-side-nav {
            position: static;
            display: flex;
            gap: 6px;
            padding: 8px;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            max-width: 100%;
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }
        .asv-side-nav::-webkit-scrollbar { height: 5px; }
        .asv-side-nav::-webkit-scrollbar-thumb { border-radius: 8px; background: var(--ems-border-control-hover); }
        .asv-side-nav a {
            min-height: 34px;
            padding: 0 10px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--ems-muted);
            text-decoration: none;
            white-space: nowrap;
            font-size: 13px;
            font-weight: 600;
            flex: 0 0 auto;
        }
        .asv-side-nav a:hover,
        .asv-side-nav a.is-active { color: var(--ems-primary); background: var(--ems-control-hover-bg); }
        .asv-stack { min-width: 0; display: grid; gap: 14px; }
        .asv-card {
            min-width: 0;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            overflow: hidden;
        }
        .asv-card-head {
            padding: 14px 16px;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface-soft);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .asv-card-title { margin: 0; color: var(--ems-text-deep); font-size: 15px; font-weight:600; letter-spacing: -.01em; display: flex; align-items: center; gap: 8px; }
        .asv-card-note { margin: 4px 0 0; color: var(--ems-muted); font-size: 12px; font-weight: 500; line-height: 1.45; }
        .asv-card-body { padding: 16px; }
        .asv-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .asv-grid.three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .asv-field { display: grid; gap: 6px; min-width: 0; }
        .asv-field label { color: var(--ems-muted); font-size: 12px; font-weight: 600; }
        .asv-input,
        .asv-select,
        .asv-textarea {
            width: 100%;
            min-width: 0;
            min-height: 38px;
            border: 1px solid var(--ems-border-control);
            border-radius: 6px;
            background: var(--ems-control-bg);
            color: var(--ems-text-deep);
            padding: 0 10px;
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            outline: none;
        }
        .asv-textarea { min-height: 72px; padding: 9px 10px; resize: vertical; }
        .asv-input:focus,
        .asv-select:focus,
        .asv-textarea:focus { border-color: var(--ems-border-focus); box-shadow: var(--ems-shadow-focus); background: var(--ems-surface); }
        .asv-input:disabled,
        .asv-select:disabled,
        .asv-textarea:disabled { opacity: .7; cursor: not-allowed; }
        .asv-table-wrap { width: 100%; overflow-x: auto; border: 1px solid var(--ems-border-light); border-radius: 8px; scrollbar-width: thin; scrollbar-color: var(--ems-border-control-hover) transparent; }
        .asv-table-wrap::-webkit-scrollbar { height: 5px; }
        .asv-table-wrap::-webkit-scrollbar-thumb { border-radius: 8px; background: var(--ems-border-control-hover); }
        .asv-table { width: 100%; min-width: 760px; border-collapse: collapse; }
        .asv-table th,
        .asv-table td { padding: 10px; border-bottom: 1px solid var(--ems-border-light); text-align: left; vertical-align: top; font-size: 13px; }
        .asv-table th { background: var(--ems-surface-soft); color: var(--ems-muted); font-size: 11px; font-weight:600; text-transform: uppercase; letter-spacing: .04em; }
        .asv-table tr:last-child td { border-bottom: 0; }
        .asv-check-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)); gap: 8px; }
        .asv-check {
            min-height: 38px;
            padding: 8px 10px;
            border: 1px solid var(--ems-border-light);
            border-radius: 6px;
            background: var(--ems-surface-soft);
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--ems-text-deep);
            font-size: 13px;
            font-weight: 600;
        }
        .asv-check input { width: 16px; height: 16px; accent-color: var(--ems-primary); flex: 0 0 auto; }
        .asv-toggle-list { display: grid; gap: 8px; }
        .asv-toggle {
            padding: 10px 12px;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }
        .asv-toggle strong { display: block; color: var(--ems-text-deep); font-size: 13px; font-weight:600; }
        .asv-toggle span span { display: block; margin-top: 2px; color: var(--ems-muted); font-size: 12px; line-height: 1.4; font-weight: 500; }
        .asv-toggle input { width: 18px; height: 18px; accent-color: var(--ems-primary); flex: 0 0 auto; }
        .asv-profile-list,
        .asv-section-list { display: grid; gap: 10px; }
        .asv-profile-card,
        .asv-section-row {
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            padding: 12px;
            display: grid;
            gap: 10px;
        }
        .asv-profile-head { display: flex; justify-content: space-between; gap: 10px; align-items: center; flex-wrap: wrap; }
        .asv-profile-head strong { color: var(--ems-text-deep); font-size: 13px; font-weight:600; }
        .asv-total-box { margin-top: 12px; padding: 12px; border: 1px solid var(--ems-border-light); border-radius: 8px; background: var(--ems-surface-soft); display: flex; justify-content: space-between; align-items: center; gap: 10px; }
        .asv-message { min-height: 22px; color: var(--ems-muted); font-size: 13px; font-weight: 500; }
        .asv-space-top { margin-top: 12px; }
        .asv-message.is-error { color: var(--ems-red); }
        .asv-message.is-success { color: var(--ems-green); }
        .asv-empty { min-height: 96px; border: 1px dashed var(--ems-border-control); border-radius: 8px; background: var(--ems-surface-soft); color: var(--ems-muted); display: grid; place-items: center; text-align: center; padding: 18px; font-size: 13px; }
        .asv-version-list { display:grid; gap:8px; margin-bottom:12px; }
        .asv-version-row { padding:10px 12px; border:1px solid var(--ems-border-light); border-radius:8px; background:var(--ems-surface-soft); display:grid; grid-template-columns:minmax(0,1fr) auto; gap:10px; align-items:center; }
        .asv-version-copy { display:grid; gap:3px; }
        .asv-version-copy strong { color:var(--ems-text-deep); font-size:13px; font-weight:600; }
        .asv-version-copy span { color:var(--ems-muted); font-size:12px; font-weight:500; line-height:1.4; }
        .asv-version-actions { display:flex; flex-wrap:wrap; gap:6px; justify-content:flex-end; }
        .asv-policy-overview{display:grid;gap:10px;padding:12px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
        .asv-policy-overview-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
        .asv-policy-overview-head strong{display:block;color:var(--ems-text-deep);font-size:14px;font-weight:600}
        .asv-policy-overview-head p{margin:3px 0 0;color:var(--ems-muted);font-size:12px;line-height:1.45}
        .asv-policy-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
        .asv-policy-link{min-height:74px;padding:10px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-text-deep);text-decoration:none;display:flex;align-items:flex-start;gap:9px}
        .asv-policy-link:hover{border-color:var(--ems-border-focus);background:var(--ems-control-hover-bg)}
        .asv-policy-link>span:first-child{width:30px;height:30px;border-radius:6px;display:grid;place-items:center;color:var(--ems-primary);background:var(--ems-blue-soft);flex:0 0 auto}
        .asv-policy-link strong{display:block;font-size:12px;font-weight:600}
        .asv-policy-link small{display:block;margin-top:2px;color:var(--ems-muted);font-size:11px;line-height:1.35;font-weight:500}
        .asv-impact-note{padding:10px 12px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-blue-soft);display:flex;align-items:flex-start;gap:9px;color:var(--ems-text);font-size:12px;line-height:1.45}
        .asv-impact-note svg{color:var(--ems-primary);margin-top:1px}
        .asv-subsection{padding:12px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:10px}
        .asv-subsection-head strong{display:block;color:var(--ems-text-deep);font-size:13px;font-weight:600}
        .asv-subsection-head p{margin:2px 0 0;color:var(--ems-muted);font-size:11px;line-height:1.4}
        .asv-tech-details{margin-top:8px}
        .asv-tech-details summary{cursor:pointer;color:var(--ems-muted);font-size:12px;font-weight:600}
        .asv-tech-details code{display:inline-block;margin-top:8px}
        .asv-settings-intro{padding:12px 14px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap}
        .asv-settings-intro strong{display:block;color:var(--ems-text-deep);font-size:14px;font-weight:600}
        .asv-settings-intro p{margin:3px 0 0;color:var(--ems-muted);font-size:12px;line-height:1.45;max-width:760px}
        .asv-policy-shell{display:grid;grid-template-columns:230px minmax(0,1fr);gap:14px;align-items:start}
        .asv-policy-sidebar{position:sticky;top:10px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);overflow:hidden}
        .asv-policy-sidebar-head{padding:13px 14px;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft)}
        .asv-policy-sidebar-head strong{display:block;color:var(--ems-text-deep);font-size:13px;font-weight:600}
        .asv-policy-sidebar-head span{display:block;margin-top:2px;color:var(--ems-muted);font-size:11px;line-height:1.35}
        .asv-policy-menu{padding:7px;display:grid;gap:3px}
        .asv-policy-menu button,.asv-advanced-menu button{width:100%;border:0;border-radius:6px;background:transparent;color:var(--ems-muted);padding:9px 10px;display:grid;grid-template-columns:28px minmax(0,1fr);gap:9px;align-items:center;text-align:left;cursor:pointer;font:inherit}
        .asv-policy-menu button:hover,.asv-policy-menu button.is-active,.asv-advanced-menu button:hover,.asv-advanced-menu button.is-active{background:var(--ems-control-hover-bg);color:var(--ems-primary)}
        .asv-policy-menu .asv-menu-icon,.asv-advanced-menu .asv-menu-icon{width:28px;height:28px;border-radius:6px;display:grid;place-items:center;background:var(--ems-surface-soft);color:inherit}
        .asv-policy-menu strong,.asv-advanced-menu strong{display:block;color:var(--ems-text-deep);font-size:12px;font-weight:600}
        .asv-policy-menu small,.asv-advanced-menu small{display:block;margin-top:1px;color:var(--ems-muted);font-size:10px;line-height:1.3;font-weight:500}
        .asv-advanced-menu{border-top:1px solid var(--ems-border-light);padding:7px}
        .asv-advanced-menu summary{list-style:none;cursor:pointer;padding:8px 9px;border-radius:6px;color:var(--ems-muted);font-size:11px;font-weight:600;display:flex;align-items:center;justify-content:space-between;gap:8px}
        .asv-advanced-menu summary::-webkit-details-marker{display:none}
        .asv-advanced-menu summary:hover{background:var(--ems-control-hover-bg);color:var(--ems-text-deep)}
        .asv-advanced-actions{display:grid;gap:3px;margin-top:4px}
        .asv-side-status{padding:12px 14px;border-top:1px solid var(--ems-border-light);background:var(--ems-surface-soft);display:grid;gap:6px}
        .asv-side-status-row{display:flex;justify-content:space-between;gap:10px;align-items:center;color:var(--ems-muted);font-size:11px}
        .asv-side-status-row strong{color:var(--ems-text-deep);font-size:11px;font-weight:600;text-align:right}
        .asv-policy-content{min-width:0}
        .asv-policy-panel{display:grid;gap:12px}
        .asv-policy-panel[hidden]{display:none!important}
        .asv-panel-head{padding:15px 16px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
        .asv-panel-head h3{margin:0;color:var(--ems-text-deep);font-size:17px;font-weight:600;letter-spacing:-.02em}
        .asv-panel-head p{margin:4px 0 0;color:var(--ems-muted);font-size:12px;line-height:1.45;max-width:720px}
        .asv-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
        .asv-summary-card{min-height:78px;padding:11px 12px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);display:grid;gap:5px;align-content:start}
        .asv-summary-card span{color:var(--ems-muted);font-size:10px;font-weight:600;letter-spacing:.04em;text-transform:uppercase}
        .asv-summary-card strong{color:var(--ems-text-deep);font-size:15px;line-height:1.2;font-weight:600;overflow-wrap:anywhere}
        .asv-summary-card small{color:var(--ems-muted);font-size:11px;line-height:1.35}
        .asv-editor{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);overflow:hidden}
        .asv-editor>summary{list-style:none;cursor:pointer;padding:13px 15px;display:flex;align-items:center;justify-content:space-between;gap:12px;background:var(--ems-surface-soft)}
        .asv-editor>summary::-webkit-details-marker{display:none}
        .asv-editor>summary:hover{background:var(--ems-control-hover-bg)}
        .asv-editor-summary{display:flex;align-items:center;gap:10px;min-width:0}
        .asv-editor-icon{width:32px;height:32px;border-radius:7px;display:grid;place-items:center;color:var(--ems-primary);background:var(--ems-blue-soft);flex:0 0 auto}
        .asv-editor-copy strong{display:block;color:var(--ems-text-deep);font-size:13px;font-weight:600}
        .asv-editor-copy span{display:block;margin-top:2px;color:var(--ems-muted);font-size:11px;line-height:1.35}
        .asv-editor-chevron{color:var(--ems-muted);transition:transform .18s ease}
        .asv-editor[open] .asv-editor-chevron{transform:rotate(180deg)}
        .asv-editor-body{padding:14px 15px;border-top:1px solid var(--ems-border-light)}
        .asv-flow-rail{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px}
        .asv-flow-step{position:relative;min-height:68px;padding:9px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);display:grid;gap:4px;align-content:start}
        .asv-flow-step span{width:24px;height:24px;border-radius:6px;display:grid;place-items:center;color:var(--ems-primary);background:var(--ems-blue-soft);font-size:10px;font-weight:600}
        .asv-flow-step strong{color:var(--ems-text-deep);font-size:11px;font-weight:600;line-height:1.25}
        .asv-flow-step small{color:var(--ems-muted);font-size:10px;line-height:1.25}
        .asv-savebar{position:sticky;bottom:8px;z-index:7;padding:10px 12px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-float,var(--ems-shadow-card));display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
        .asv-savebar-copy{display:flex;align-items:center;gap:9px;min-width:0}
        .asv-save-dot{width:8px;height:8px;border-radius:50%;background:var(--ems-green);flex:0 0 auto}
        .asv-savebar.is-dirty .asv-save-dot{background:var(--ems-orange)}
        .asv-savebar-copy strong{display:block;color:var(--ems-text-deep);font-size:12px;font-weight:600}
        .asv-savebar-copy span{display:block;margin-top:1px;color:var(--ems-muted);font-size:11px;line-height:1.35}
        .asv-savebar-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .asv-mode-banner{padding:11px 12px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:flex;align-items:flex-start;gap:10px}
        .asv-mode-banner strong{display:block;color:var(--ems-text-deep);font-size:12px;font-weight:600}
        .asv-mode-banner span{display:block;margin-top:2px;color:var(--ems-muted);font-size:11px;line-height:1.4}
        @media (max-width: 1050px){.asv-policy-shell{grid-template-columns:1fr}.asv-policy-sidebar{position:static}.asv-policy-menu{grid-template-columns:repeat(5,minmax(0,1fr));overflow-x:auto}.asv-policy-menu button{grid-template-columns:1fr;justify-items:center;text-align:center}.asv-policy-menu small{display:none}.asv-policy-menu .asv-menu-icon{width:30px;height:30px}.asv-side-status{display:none}.asv-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.asv-flow-rail{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media (max-width: 640px){.asv-policy-menu{grid-template-columns:1fr 1fr}.asv-summary-grid{grid-template-columns:1fr}.asv-flow-rail{grid-template-columns:1fr 1fr}.asv-savebar{bottom:4px}.asv-savebar-actions{width:100%}.asv-savebar-actions .asv-btn{flex:1}}
        @media (max-width: 900px){.asv-policy-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media (max-width: 640px){.asv-policy-grid{grid-template-columns:1fr}}
        @media (max-width: 1180px) { .asv-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 900px) { .asv-grid.three, .asv-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 760px) { .asv-grid, .asv-grid.three, .asv-kpi-grid { grid-template-columns: 1fr; } .asv-actions, .erp-page-actions.asv-actions { width: 100%; justify-content: stretch; } .asv-actions .asv-btn, .asv-actions .asv-chip { flex: 1; } .asv-card-head { flex-direction: column; } }
    </style>

    <?php if (!empty($nav) && empty($workspace_embed)): ?>
        <nav class="asv-nav" aria-label="Appraisal pages">
            <?php foreach ($nav as $item): ?>
                <a href="#<?= hrms_ap_e($item['route'] ?? 'appraisal-overview'); ?>" class="<?= !empty($item['active']) ? 'is-active' : ''; ?>"><?= hrms_ap_e($item['label'] ?? 'Appraisals'); ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <header class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="erp-page-eyebrow">Appraisals</span>
            <h2 class="erp-page-title"><?= hrms_ap_e($title); ?></h2>
            <p class="erp-page-desc">Configure clear brand-wide defaults for who participates, how appraisal scoring works, how reviews move, and what employees see after publication.</p>
        </div>
        <div class="erp-page-actions asv-actions">
            <span class="asv-chip <?= $canManage ? 'green' : 'orange'; ?>"><i data-lucide="shield-check"></i><?= $canManage ? 'Manage access' : 'View only'; ?></span>
            <button type="button" class="asv-btn" data-asv-reset <?= (!$canManage || !$schemaReady) ? 'disabled' : ''; ?>><i data-lucide="rotate-ccw"></i> Load enterprise defaults</button>
            <button type="button" class="asv-btn primary" data-asv-save <?= (!$canManage || !$schemaReady) ? 'disabled' : ''; ?>><i data-lucide="save"></i> Save Policy Changes</button>
        </div>
    </header>

    <?php if (!$schemaReady): ?>
        <div class="asv-alert" role="alert"><i data-lucide="triangle-alert"></i><div><strong>Appraisal configuration is unavailable.</strong><br>Please contact your system administrator.<details class="asv-tech-details"><summary>Technical details (administrators)</summary><p>Required appraisal tables could not be loaded. Do not run the obsolete filename <code>hrms_appraisals_workflow_schema.sql</code> — it does not exist. Apply the additive SQL files documented in <code>docs/appraisals/APPRAISALS_SCHEMA_INVENTORY.md</code> in order: integrity → backend hardening → enterprise workflow → letters native.</p></details></div></div>
    <?php elseif (!$canManage): ?>
        <div class="asv-alert"><i data-lucide="eye"></i><div><strong>View only mode.</strong><br>Your role can view appraisal settings, but cannot update them.</div></div>
    <?php endif; ?>

    <section class="asv-kpi-grid" data-asv-cards>
        <?php foreach ($cards as $i => $card): ?>
            <?php $icons = array('gauge', 'scale', 'layers-3', 'layout-list', 'badge-check', 'user-check', 'eye'); ?>
            <article class="asv-kpi">
                <div><span><?= hrms_ap_e($card['label'] ?? 'Metric'); ?></span><strong><?= hrms_ap_e($card['value'] ?? '—'); ?></strong><small><?= hrms_ap_e($card['note'] ?? ''); ?></small></div>
                <div class="asv-kpi-icon"><i data-lucide="<?= hrms_ap_e($icons[$i % count($icons)]); ?>"></i></div>
            </article>
        <?php endforeach; ?>
    </section>

    <?php if (!$schemaReady): ?>
        <section class="asv-card">
            <div class="asv-card-head"><div><h3 class="asv-card-title"><i data-lucide="database"></i> Missing database tables</h3><p class="asv-card-note">These tables are required before settings can be saved.</p></div></div>
            <div class="asv-card-body">
                <?php if (!empty($missingTables)): ?>
                    <div class="asv-section-list"><?php foreach ($missingTables as $table): ?><code class="asv-chip red"><?= hrms_ap_e($table); ?></code><?php endforeach; ?></div>
                <?php else: ?>
                    <div class="asv-empty">Schema readiness could not be verified.</div>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="asv-settings-intro">
            <div>
                <strong>Brand-wide appraisal policy defaults</strong>
                <p>Configure only the rules that should apply across future and editable cycles. Published cycles keep their frozen template, rating scale, score profile and scoring snapshot.</p>
            </div>
            <span class="asv-chip green"><i data-lucide="shield-check"></i> <?= $canManage ? 'Manage access' : 'View only'; ?></span>
        </section>

        <div class="asv-policy-shell">
            <aside class="asv-policy-sidebar" aria-label="Appraisal settings navigation">
                <div class="asv-policy-sidebar-head"><strong>Settings</strong><span>Choose one policy area at a time.</span></div>
                <nav class="asv-policy-menu">
                    <button type="button" class="is-active" data-asv-policy-nav="participation"><span class="asv-menu-icon"><i data-lucide="users"></i></span><span><strong>Participation</strong><small>Who can enter appraisal cycles</small></span></button>
                    <button type="button" data-asv-policy-nav="scoring"><span class="asv-menu-icon"><i data-lucide="scale"></i></span><span><strong>Scoring</strong><small>Rating scale and score profiles</small></span></button>
                    <button type="button" data-asv-policy-nav="attendance"><span class="asv-menu-icon"><i data-lucide="calendar-check"></i></span><span><strong>Attendance</strong><small>Evidence and scoring treatment</small></span></button>
                    <button type="button" data-asv-policy-nav="workflow"><span class="asv-menu-icon"><i data-lucide="git-branch"></i></span><span><strong>Workflow</strong><small>Reviewers, deadlines and recovery</small></span></button>
                    <button type="button" data-asv-policy-nav="results"><span class="asv-menu-icon"><i data-lucide="badge-check"></i></span><span><strong>Results</strong><small>Publication, grades and employee view</small></span></button>
                </nav>
                <details class="asv-advanced-menu">
                    <summary><span>Advanced</span><i data-lucide="chevron-down"></i></summary>
                    <div class="asv-advanced-actions">
                        <button type="button" data-asv-policy-nav="advanced"><span class="asv-menu-icon"><i data-lucide="blocks"></i></span><span><strong>Template building defaults</strong><small>Allowed section types</small></span></button>
                        <?php if ($canManage): ?><button type="button" data-asv-reset><span class="asv-menu-icon"><i data-lucide="rotate-ccw"></i></span><span><strong>Load enterprise defaults</strong><small>Loads defaults into the editor only</small></span></button><?php endif; ?>
                    </div>
                </details>
                <div class="asv-side-status">
                    <div class="asv-side-status-row"><span>Policy</span><strong>Enterprise Default</strong></div>
                    <div class="asv-side-status-row"><span>Status</span><strong data-save-title><?= !empty($settings['exists']) ? 'Configured' : 'Using defaults'; ?></strong></div>
                    <div class="asv-side-status-row"><span>Last saved</span><strong data-save-note><?= !empty($settings['updated_at']) ? hrms_ap_e($settings['updated_at']) : 'Not yet saved'; ?></strong></div>
                </div>
            </aside>

            <main class="asv-policy-content">
                <section class="asv-policy-panel" data-asv-policy-panel="participation">
                    <div class="asv-panel-head"><div><h3>Participation</h3><p>Define who is eligible to receive an appraisal assignment. Cycle-specific scope still decides the final employee population.</p></div><span class="asv-chip"><i data-lucide="users"></i> Eligibility defaults</span></div>
                    <div class="asv-summary-grid">
                        <article class="asv-summary-card"><span>User groups</span><strong data-asv-summary="participation-users">—</strong><small>Included HRMS user types</small></article>
                        <article class="asv-summary-card"><span>Minimum service</span><strong data-asv-summary="participation-service">—</strong><small>Before an employee is eligible</small></article>
                        <article class="asv-summary-card"><span>HRMS login</span><strong data-asv-summary="participation-login">—</strong><small>Login requirement for assignment creation</small></article>
                    </div>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="user-cog"></i></span><span class="asv-editor-copy"><strong>Edit participation policy</strong><span>Employee types, stages, service rules and special cases.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-eligibility">
                            <div class="asv-grid three">
                                <div class="asv-field"><label>User types</label><div class="asv-check-grid" data-list="appraisable.include_user_types"></div></div>
                                <div class="asv-field"><label>Employment types</label><div class="asv-check-grid" data-list="appraisable.include_employment_types"></div></div>
                                <div class="asv-field"><label>Employment stages</label><div class="asv-check-grid" data-list="appraisable.include_employment_stages"></div></div>
                            </div>
                            <div class="asv-grid asv-space-top">
                                <div class="asv-field"><label>Minimum service days before appraisal</label><input class="asv-input" type="number" min="0" max="3650" data-rule="appraisable.minimum_service_days" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Exclude statuses</label><div class="asv-check-grid" data-list="appraisable.exclude_statuses"></div></div>
                            </div>
                            <div class="asv-toggle-list asv-space-top">
                                <label class="asv-toggle"><span><strong>Include brand admins</strong><span>Admins/owners get self-review assignments only when included by cycle scope.</span></span><input type="checkbox" data-rule-check="appraisable.include_brand_admins" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Include contractors</strong><span>Contractors can be included in cycles when active and within scope.</span></span><input type="checkbox" data-rule-check="appraisable.include_contractors" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Exclude joined-after-cycle-start</strong><span>Prevents new joiners from entering cycles for periods before they joined.</span></span><input type="checkbox" data-rule-check="appraisable.exclude_joined_after_cycle_start" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Require login enabled</strong><span>Only create assignments for users who can login to HRMS.</span></span><input type="checkbox" data-rule-check="appraisable.require_login_enabled" <?= !$canManage ? 'disabled' : ''; ?>></label>
                            </div>
                        </div>
                    </details>
                </section>

                <section class="asv-policy-panel" data-asv-policy-panel="scoring" hidden>
                    <div class="asv-panel-head"><div><h3>Scoring</h3><p>Manage the rating language employees and managers use, plus the score profiles that determine weighted appraisal outcomes.</p></div><span class="asv-chip purple"><i data-lucide="scale"></i> Version controlled</span></div>
                    <div class="asv-summary-grid">
                        <article class="asv-summary-card"><span>Rating scale</span><strong data-asv-summary="rating-scale">—</strong><small>Current editor scale</small></article>
                        <article class="asv-summary-card"><span>Default score profile</span><strong data-asv-summary="default-profile">—</strong><small>Used as the default cycle scoring mix</small></article>
                        <article class="asv-summary-card"><span>Default total</span><strong data-asv-summary="weight-total">—</strong><small>Must equal exactly 100%</small></article>
                    </div>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="star"></i></span><span class="asv-editor-copy"><strong>Manage rating scale</strong><span>Inspect versions, anchors and score percentages.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-rating">
                            <div class="asv-impact-note"><i data-lucide="lock-keyhole"></i><span><strong>Published-cycle versions are immutable.</strong> Load a version to inspect it, or clone/create a new version before changing a policy already used by a published cycle.</span></div>
                            <div class="asv-version-list asv-space-top" data-asv-rating-versions><div class="asv-empty">Loading rating scale versions…</div></div>
                            <div class="asv-grid">
                                <div class="asv-field"><label>Scale type</label><select class="asv-select" data-scale-type <?= !$canManage ? 'disabled' : ''; ?>><option value="rating_5">1 to 5 rating</option><option value="rating_10">1 to 10 rating</option></select></div>
                                <div class="asv-field"><label>Current max</label><input class="asv-input" data-scale-max disabled></div>
                            </div>
                            <div class="asv-table-wrap asv-space-top"><table class="asv-table"><thead><tr><th>Value</th><th>Label</th><th>Anchor description</th><th>Score %</th></tr></thead><tbody data-rating-anchors></tbody></table></div>
                            <?php if ($canManage): ?><div class="asv-actions asv-space-top"><button type="button" class="asv-btn" data-asv-save-version="rating_scale"><i data-lucide="copy-plus"></i> Create New Rating Version</button></div><?php endif; ?>
                        </div>
                    </details>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="pie-chart"></i></span><span class="asv-editor-copy"><strong>Manage score profiles</strong><span>Default score mix, reusable profiles and version history.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-profiles">
                            <div class="asv-impact-note"><i data-lucide="lock-keyhole"></i><span><strong>Published-cycle profiles are immutable.</strong> Clone a locked version to create a new scoring policy.</span></div>
                            <div class="asv-version-list asv-space-top" data-asv-weight-versions><div class="asv-empty">Loading weight profile versions…</div></div>
                            <div class="asv-grid three">
                                <div class="asv-field"><label>Self review %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-weight="self_review" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Manager review %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-weight="manager_review" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>KRA / target %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-weight="kra_target" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Attendance %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-weight="attendance" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Behavior %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-weight="behavior" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>HR calibration %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-weight="hr_calibration" <?= !$canManage ? 'disabled' : ''; ?>></div>
                            </div>
                            <div class="asv-total-box"><strong>Default total</strong><span class="asv-chip" data-weight-total>100%</span></div>
                            <div class="asv-grid asv-space-top"><div class="asv-field"><label>Default profile</label><select class="asv-select" data-default-profile <?= !$canManage ? 'disabled' : ''; ?>></select></div></div>
                            <div class="asv-profile-list asv-space-top" data-profile-list></div>
                            <?php if ($canManage): ?><div class="asv-actions asv-space-top"><button type="button" class="asv-btn" data-add-profile><i data-lucide="plus"></i> Add Profile</button><button type="button" class="asv-btn" data-asv-save-version="weight_profile"><i data-lucide="copy-plus"></i> Create New Score Profile Version</button></div><?php endif; ?>
                        </div>
                    </details>
                </section>

                <section class="asv-policy-panel" data-asv-policy-panel="attendance" hidden>
                    <div class="asv-panel-head"><div><h3>Attendance</h3><p>Control whether attendance contributes to appraisal evidence and scoring, and how exceptions are treated.</p></div><span class="asv-chip"><i data-lucide="calendar-check"></i> HRMS attendance source</span></div>
                    <div class="asv-summary-grid">
                        <article class="asv-summary-card"><span>Attendance use</span><strong data-asv-summary="attendance-mode">—</strong><small>Current appraisal treatment</small></article>
                        <article class="asv-summary-card"><span>Missing data</span><strong data-asv-summary="attendance-missing">—</strong><small>How missing attendance affects scoring</small></article>
                        <article class="asv-summary-card"><span>Maximum score</span><strong data-asv-summary="attendance-max">—</strong><small>Attendance component ceiling</small></article>
                    </div>
                    <div class="asv-mode-banner"><i data-lucide="info"></i><div><strong>Current backend supports attendance as a combined evidence + score component.</strong><span>Turn it off to exclude attendance completely. When enabled, the options below control penalties, positive support signals and missing-data handling.</span></div></div>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="sliders-horizontal"></i></span><span class="asv-editor-copy"><strong>Edit attendance treatment</strong><span>Inclusion, missing data, penalties and positive signals.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-attendance">
                            <div class="asv-toggle-list">
                                <label class="asv-toggle"><span><strong>Use attendance in appraisal</strong><span>Show attendance evidence and include the attendance component in scoring.</span></span><input type="checkbox" data-rule-check="attendance.enabled" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Exclude attendance when missing</strong><span>If no attendance exists for the review period, drop attendance weight and redistribute it across the other score components.</span></span><input type="checkbox" data-rule-check="attendance.exclude_when_missing" <?= !$canManage ? 'disabled' : ''; ?>></label>
                            </div>
                            <div class="asv-subsection asv-space-top"><div class="asv-subsection-head"><strong>Scoring treatment</strong><p>Apply only when attendance is enabled for appraisal scoring.</p></div>
                                <div class="asv-grid three">
                                    <div class="asv-field"><label>Approved leave penalty</label><select class="asv-select" data-rule="attendance.approved_leave_penalty" <?= !$canManage ? 'disabled' : ''; ?>><option value="none">None</option><option value="low">Low</option><option value="medium">Medium</option><option value="high">High</option></select></div>
                                    <div class="asv-field"><label>Late penalty % per day</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="attendance.late_penalty_pct" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                    <div class="asv-field"><label>Absence / LOP penalty %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="attendance.absence_penalty_pct" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                    <div class="asv-field"><label>Missed punch penalty %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="attendance.missed_punch_penalty_pct" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                    <div class="asv-field"><label>Manual correction penalty %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="attendance.manual_correction_penalty_pct" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                    <div class="asv-field"><label>Max attendance score</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="attendance.max_attendance_score" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                </div>
                            </div>
                            <div class="asv-subsection asv-space-top"><div class="asv-subsection-head"><strong>Positive support signals</strong><p>Optional positive evidence; never the sole basis of an appraisal outcome.</p></div>
                                <div class="asv-toggle-list">
                                    <label class="asv-toggle"><span><strong>Overtime can support score</strong><span>Use overtime as a positive support signal, not as the main appraisal result.</span></span><input type="checkbox" data-rule-check="attendance.overtime_bonus_enabled" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                    <label class="asv-toggle"><span><strong>Week-off / holiday support bonus</strong><span>Recognize approved support on off days as a positive signal.</span></span><input type="checkbox" data-rule-check="attendance.week_off_support_bonus_enabled" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                </div>
                            </div>
                        </div>
                    </details>
                </section>

                <section class="asv-policy-panel" data-asv-policy-panel="workflow" hidden>
                    <div class="asv-panel-head"><div><h3>Workflow</h3><p>Set reviewer defaults, timing behavior and recovery rules. Cycle-specific dates and confirmed reviewer mappings remain authoritative.</p></div><span class="asv-chip"><i data-lucide="git-branch"></i> Review lifecycle</span></div>
                    <div class="asv-flow-rail" aria-label="Appraisal workflow">
                        <div class="asv-flow-step"><span>1</span><strong>Self Review</strong><small>Employee</small></div>
                        <div class="asv-flow-step"><span>2</span><strong>Manager Review</strong><small>Assigned reviewer</small></div>
                        <div class="asv-flow-step"><span>3</span><strong>Approval</strong><small>Workflow approver</small></div>
                        <div class="asv-flow-step"><span>4</span><strong>HR Calibration</strong><small>HR</small></div>
                        <div class="asv-flow-step"><span>5</span><strong>Management</strong><small>Final approval</small></div>
                        <div class="asv-flow-step"><span>6</span><strong>Publish</strong><small>Employee result</small></div>
                    </div>
                    <div class="asv-summary-grid">
                        <article class="asv-summary-card"><span>Primary reviewer</span><strong data-asv-summary="reviewer-rule">—</strong><small>Default reviewer suggestion rule</small></article>
                        <article class="asv-summary-card"><span>Self review</span><strong data-asv-summary="self-days">—</strong><small>Default completion window</small></article>
                        <article class="asv-summary-card"><span>Manager review</span><strong data-asv-summary="manager-days">—</strong><small>Default completion window</small></article>
                    </div>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="users-round"></i></span><span class="asv-editor-copy"><strong>Reviewer assignment</strong><span>Suggestions, required mappings and reviewer conflict rules.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-reviewers">
                            <div class="asv-grid">
                                <div class="asv-field"><label>Primary reviewer rule</label><select class="asv-select" data-rule="reviewer.primary_reviewer_rule" <?= !$canManage ? 'disabled' : ''; ?>><option value="department_manager">Department manager</option><option value="designation_reports_to">Designation reports-to</option><option value="manual_only">Manual only</option></select></div>
                                <div class="asv-field"><label>HR owner rule</label><select class="asv-select" data-rule="reviewer.hr_owner_rule" <?= !$canManage ? 'disabled' : ''; ?>><option value="cycle_creator">Cycle creator</option><option value="brand_admin">Brand admin</option><option value="manual_only">Manual only</option></select></div>
                            </div>
                            <div class="asv-toggle-list asv-space-top">
                                <label class="asv-toggle"><span><strong>Require reviewer before launch</strong><span>Blocks a clean cycle launch when an eligible employee has no valid reviewer.</span></span><input type="checkbox" data-rule-check="reviewer.require_reviewer_before_publish" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Allow manual reviewer override</strong><span>HR can replace the suggested reviewer during cycle setup and the override is cycle-specific.</span></span><input type="checkbox" data-rule-check="reviewer.allow_manual_reviewer_override" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Enable second reviewer policy</strong><span>Stores the policy for skip-level or secondary review workflows where enabled.</span></span><input type="checkbox" data-rule-check="reviewer.allow_second_reviewer" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Block reviewer self-conflict</strong><span>An employee cannot be assigned as the manager reviewer for their own appraisal.</span></span><input type="checkbox" data-rule-check="reviewer.block_self_review_by_manager" <?= !$canManage ? 'disabled' : ''; ?>></label>
                            </div>
                        </div>
                    </details>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="clock-3"></i></span><span class="asv-editor-copy"><strong>Deadlines & reminders</strong><span>Default durations, reminders, escalation and grace period.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-workflow">
                            <div class="asv-grid three">
                                <div class="asv-field"><label>Default self-review duration (days)</label><input class="asv-input" type="number" min="1" max="90" data-reminder="self_review_due_days" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Default manager-review duration (days)</label><input class="asv-input" type="number" min="1" max="90" data-reminder="manager_review_due_days" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>First reminder (days before due)</label><input class="asv-input" type="number" min="0" max="30" data-reminder="first_reminder_days_before_due" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Overdue escalation after (days)</label><input class="asv-input" type="number" min="0" max="30" data-reminder="overdue_escalation_days" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Grace period (days)</label><input class="asv-input" type="number" min="0" max="30" data-reminder="grace_days" <?= !$canManage ? 'disabled' : ''; ?>></div>
                            </div>
                        </div>
                    </details>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="rotate-ccw"></i></span><span class="asv-editor-copy"><strong>Recovery & exceptions</strong><span>Deadline enforcement, HR overrides and reopen requirements.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body">
                            <div class="asv-toggle-list">
                                <label class="asv-toggle"><span><strong>Hard deadline</strong><span>Block save and submit after the due date plus grace period.</span></span><input type="checkbox" data-reminder-check="hard_deadline" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Soft deadline</strong><span>Allow draft saves after the window while normal submission remains gated.</span></span><input type="checkbox" data-reminder-check="soft_deadline" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Allow HR deadline override</strong><span>Authorized HR/admin users may act outside the normal date window with audit context.</span></span><input type="checkbox" data-reminder-check="allow_hr_override" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Reopen requires reason</strong><span>Cycle and assignment recovery actions must include an auditable reason.</span></span><input type="checkbox" data-reminder-check="reopen_requires_reason" <?= !$canManage ? 'disabled' : ''; ?>></label>
                            </div>
                        </div>
                    </details>
                </section>

                <section class="asv-policy-panel" data-asv-policy-panel="results" hidden>
                    <div class="asv-panel-head"><div><h3>Results & Publication</h3><p>Control final score policy, publication safeguards, grade mapping and what employees/managers can see after publication.</p></div><span class="asv-chip green"><i data-lucide="badge-check"></i> Published result policy</span></div>
                    <div class="asv-summary-grid">
                        <article class="asv-summary-card"><span>Final score</span><strong data-asv-summary="result-source">—</strong><small>Source used for the final result</small></article>
                        <article class="asv-summary-card"><span>Publication</span><strong data-asv-summary="publication-rule">—</strong><small>Finalization requirement</small></article>
                        <article class="asv-summary-card"><span>Grade bands</span><strong data-asv-summary="grade-count">—</strong><small>Configured published-result grades</small></article>
                    </div>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="calculator"></i></span><span class="asv-editor-copy"><strong>Final result policy</strong><span>Score source, calibration limits, thresholds and publication safeguards.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-results">
                            <div class="asv-grid three">
                                <div class="asv-field"><label>Final score source</label><select class="asv-select" data-rule="result.final_score_source" <?= !$canManage ? 'disabled' : ''; ?>><option value="weighted_formula">Weighted formula</option><option value="hr_final_rating">HR final rating only</option></select></div>
                                <div class="asv-field"><label>Max HR adjustment %</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="result.max_hr_adjustment_pct" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>PIP threshold</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="legacy.pip_threshold" <?= !$canManage ? 'disabled' : ''; ?>></div>
                                <div class="asv-field"><label>Promotion threshold</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-rule="legacy.promotion_threshold" <?= !$canManage ? 'disabled' : ''; ?>></div>
                            </div>
                            <div class="asv-toggle-list asv-space-top">
                                <label class="asv-toggle"><span><strong>Require HR rating-change reason</strong><span>HR must give reason when changing final rating beyond manager recommendation.</span></span><input type="checkbox" data-rule-check="result.require_hr_change_reason" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Publish requires finalized</strong><span>Only finalized calibration rows can be published.</span></span><input type="checkbox" data-rule-check="result.publish_requires_finalized" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Lock after publish</strong><span>Prevent edits after publication unless the workflow is explicitly reopened.</span></span><input type="checkbox" data-rule-check="legacy.lock_after_publish" <?= !$canManage ? 'disabled' : ''; ?>></label>
                            </div>
                        </div>
                    </details>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="eye"></i></span><span class="asv-editor-copy"><strong>Employee & manager experience</strong><span>Visibility, downloads, acknowledgement and reserved appeal policy.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body">
                            <div class="asv-toggle-list">
                                <label class="asv-toggle"><span><strong>Employee sees result after publish</strong><span>Hide final result until HR publishes.</span></span><input type="checkbox" data-rule-check="legacy.employee_can_view_after_publish" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Manager sees team results</strong><span>Allow managers to view published team results.</span></span><input type="checkbox" data-rule-check="legacy.manager_can_view_team_results" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Show score breakdown</strong><span>Show component-wise result breakdown.</span></span><input type="checkbox" data-rule-check="legacy.show_score_breakdown" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Allow employee download</strong><span>Allow result download after publication.</span></span><input type="checkbox" data-rule-check="legacy.allow_employee_download" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Employee acknowledgement required</strong><span>Require the employee to acknowledge that they reviewed the published appraisal result.</span></span><input type="checkbox" data-rule-check="result.employee_acknowledgement_required" <?= !$canManage ? 'disabled' : ''; ?>></label>
                                <label class="asv-toggle"><span><strong>Reserve result appeal policy</strong><span>Stores the policy flag only. The employee appeal workflow is not currently exposed in the appraisal UI.</span></span><input type="checkbox" data-rule-check="result.allow_result_appeal" <?= !$canManage ? 'disabled' : ''; ?>></label>
                            </div>
                        </div>
                    </details>
                    <details class="asv-editor">
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="award"></i></span><span class="asv-editor-copy"><strong>Grade scale</strong><span>Score bands used for published appraisal outcomes.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-grades">
                            <div class="asv-table-wrap"><table class="asv-table"><thead><tr><th>Grade</th><th>Label</th><th>Min score</th><th>Max score</th><th>Action</th></tr></thead><tbody data-grade-body></tbody></table></div>
                            <?php if ($canManage): ?><div class="asv-actions asv-space-top"><button type="button" class="asv-btn" data-add-grade><i data-lucide="plus"></i> Add Grade</button></div><?php endif; ?>
                        </div>
                    </details>
                </section>

                <section class="asv-policy-panel" data-asv-policy-panel="advanced" hidden>
                    <div class="asv-panel-head"><div><h3>Advanced — Template Building Defaults</h3><p>Defines the section categories available to template designers. This does not edit sections inside an existing template.</p></div><span class="asv-chip orange"><i data-lucide="blocks"></i> Advanced</span></div>
                    <div class="asv-mode-banner"><i data-lucide="info"></i><div><strong>Use this only when changing the global template-building vocabulary.</strong><span>Most HR users should create or edit actual sections from Appraisal Setup → Templates instead.</span></div></div>
                    <details class="asv-editor" open>
                        <summary><span class="asv-editor-summary"><span class="asv-editor-icon"><i data-lucide="layout-list"></i></span><span class="asv-editor-copy"><strong>Allowed section types</strong><span>KRA, competency, behavior, attendance evidence, manager feedback and other reusable section categories.</span></span></span><i class="asv-editor-chevron" data-lucide="chevron-down"></i></summary>
                        <div class="asv-editor-body" id="asv-sections"><div class="asv-section-list" data-section-list></div><?php if ($canManage): ?><div class="asv-actions asv-space-top"><button type="button" class="asv-btn" data-add-section><i data-lucide="plus"></i> Add Section Type</button></div><?php endif; ?></div>
                    </details>
                </section>
            </main>
        </div>

        <div class="asv-savebar" data-asv-savebar>
            <div class="asv-savebar-copy"><span class="asv-save-dot"></span><div><strong data-asv-save-state><?= !empty($settings['exists']) ? 'Policy changes saved' : 'Using enterprise defaults'; ?></strong><span data-asv-save-state-note><?= !empty($settings['updated_at']) ? 'Last saved: ' . hrms_ap_e($settings['updated_at']) : 'Save once to store brand-specific policy defaults.'; ?></span></div></div>
            <div class="asv-savebar-actions"><div class="asv-message" data-message></div><?php if ($canManage): ?><button type="button" class="asv-btn primary" data-asv-save <?= !$schemaReady ? 'disabled' : ''; ?>><i data-lucide="save"></i> Save Policy Changes</button><?php endif; ?></div>
        </div>
    <?php endif; ?>

    <script type="application/json" data-asv-boot><?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
    <script>
    (function () {
        var page = document.querySelector('[data-appraisal-settings-page]');
        if (!page || page.dataset.ready === '1') return;
        page.dataset.ready = '1';

        var boot = {};
        try { boot = JSON.parse((page.querySelector('[data-asv-boot]') || {}).textContent || '{}') || {}; } catch (e) { boot = {}; }
        var canManage = !!boot.can_manage;
        var schemaReady = !!boot.schema_ready;
        var endpoints = boot.endpoints || {};
        var catalog = { rating_scales: [], weight_profiles: [] };
        var saveBtn = page.querySelector('[data-asv-save]');
        var msg = page.querySelector('[data-message]');
        var settings = mergeSettings(boot.settings || {});
        var lists = {
            user_types: ['brand_admin', 'employee', 'contractor'],
            employment_types: ['full_time', 'part_time', 'contract', 'intern', 'consultant'],
            employment_stages: ['onboarding', 'intern', 'trainee', 'probation', 'confirmed', 'contract_active', 'notice_period'],
            exclude_statuses: ['inactive', 'blocked', 'resigned']
        };

        function defaults() {
            return {
                rating_scale: {
                    type: 'rating_5', min: 1, max: 5,
                    labels: { '1': 'Needs Improvement', '2': 'Developing', '3': 'Meets Expectations', '4': 'Exceeds Expectations', '5': 'Outstanding' },
                    anchors: [
                        { value: 1, label: 'Needs Improvement', description: 'Does not consistently meet role expectations and needs a clear improvement plan.', score_pct: 25 },
                        { value: 2, label: 'Developing', description: 'Partially meets expectations but needs manager support and closer follow-up.', score_pct: 50 },
                        { value: 3, label: 'Meets Expectations', description: 'Reliably meets expectations for the role and review period.', score_pct: 70 },
                        { value: 4, label: 'Exceeds Expectations', description: 'Often exceeds role expectations with clear positive impact.', score_pct: 85 },
                        { value: 5, label: 'Outstanding', description: 'Consistently delivers exceptional measurable impact beyond expectations.', score_pct: 100 }
                    ]
                },
                weightage: {
                    self_review: 15, manager_review: 40, kra_target: 25, attendance: 10, behavior: 5, hr_calibration: 5,
                    default_profile_key: 'general_staff',
                    section_types: [
                        { key: 'kra_goals', label: 'KRA / Goals', active: 1, default_weight: 35, scoring_mode: 'target_vs_actual' },
                        { key: 'competency', label: 'Competency', active: 1, default_weight: 20, scoring_mode: 'rating' },
                        { key: 'behavior', label: 'Behavior & Discipline', active: 1, default_weight: 10, scoring_mode: 'rating' },
                        { key: 'attendance', label: 'Attendance Evidence', active: 1, default_weight: 10, scoring_mode: 'system_score' },
                        { key: 'manager_feedback', label: 'Manager Feedback', active: 1, default_weight: 15, scoring_mode: 'rating_comment' },
                        { key: 'hr_calibration', label: 'HR Calibration', active: 1, default_weight: 10, scoring_mode: 'calibration' }
                    ],
                    profiles: [
                        { profile_key: 'general_staff', profile_name: 'General Staff', applies_to: { user_types: ['employee'], employment_types: ['full_time','part_time','intern','consultant'], employment_stages: ['intern','trainee','probation','confirmed'] }, weights: { kra_target: 30, manager_review: 35, competency: 15, attendance: 10, hr_calibration: 10 } },
                        { profile_key: 'production_staff', profile_name: 'Production / Field Staff', applies_to: { user_types: ['employee','contractor'], employment_types: ['full_time','contract'], employment_stages: ['probation','confirmed','contract_active'] }, weights: { kra_target: 40, quality: 20, attendance: 15, behavior: 10, manager_review: 15 } },
                        { profile_key: 'managerial', profile_name: 'Managers / Leads', applies_to: { user_types: ['employee','brand_admin'], employment_types: ['full_time'], employment_stages: ['probation','confirmed'] }, weights: { team_performance: 35, leadership: 25, process_control: 20, people_development: 20 } }
                    ]
                },
                grade_mapping: [
                    { grade: 'A+', label: 'Outstanding', min_score: 90, max_score: 100 },
                    { grade: 'A', label: 'Exceeds Expectations', min_score: 80, max_score: 89.99 },
                    { grade: 'B', label: 'Meets Expectations', min_score: 65, max_score: 79.99 },
                    { grade: 'C', label: 'Needs Improvement', min_score: 50, max_score: 64.99 },
                    { grade: 'PIP', label: 'Performance Improvement Plan', min_score: 0, max_score: 49.99 }
                ],
                visibility_rules: {
                    employee_can_view_after_publish: 1, manager_can_view_team_results: 1, show_score_breakdown: 1, allow_employee_download: 1, pip_threshold: 50, promotion_threshold: 85, lock_after_publish: 1,
                    appraisable_rules: { include_user_types: ['brand_admin','employee','contractor'], include_employment_types: ['full_time','part_time','contract','intern','consultant'], include_employment_stages: ['intern','trainee','probation','confirmed','contract_active','notice_period'], exclude_statuses: ['inactive','blocked','resigned'], minimum_service_days: 30, include_brand_admins: 1, include_contractors: 1, exclude_joined_after_cycle_start: 1, require_login_enabled: 0 },
                    attendance_rules: { enabled: 1, exclude_when_missing: 1, approved_leave_penalty: 'low', late_penalty_pct: 1.5, absence_penalty_pct: 8, missed_punch_penalty_pct: 2, manual_correction_penalty_pct: 1, overtime_bonus_enabled: 1, week_off_support_bonus_enabled: 1, max_attendance_score: 100 },
                    reviewer_rules: { primary_reviewer_rule: 'department_manager', hr_owner_rule: 'cycle_creator', require_reviewer_before_publish: 1, allow_manual_reviewer_override: 1, allow_second_reviewer: 0, block_self_review_by_manager: 1 },
                    final_score_rules: { final_score_source: 'weighted_formula', require_hr_change_reason: 1, max_hr_adjustment_pct: 15, publish_requires_finalized: 1, employee_acknowledgement_required: 0, allow_result_appeal: 0 }
                },
                reminder_rules: { self_review_due_days: 7, manager_review_due_days: 7, first_reminder_days_before_due: 3, overdue_escalation_days: 2, hard_deadline: 0, soft_deadline: 1, grace_days: 3, allow_hr_override: 1, reopen_requires_reason: 1 }
            };
        }
        function clone(o) { return JSON.parse(JSON.stringify(o || {})); }
        function mergeSettings(input) {
            var out = defaults(); input = input || {};
            ['rating_scale','weightage','visibility_rules','reminder_rules'].forEach(function (key) { out[key] = deepMerge(out[key], input[key] || {}); });
            if (Array.isArray(input.grade_mapping) && input.grade_mapping.length) out.grade_mapping = input.grade_mapping;
            return out;
        }
        function deepMerge(base, add) { var out = clone(base); Object.keys(add || {}).forEach(function (k) { out[k] = (add[k] && typeof add[k] === 'object' && !Array.isArray(add[k]) && out[k] && typeof out[k] === 'object' && !Array.isArray(out[k])) ? deepMerge(out[k], add[k]) : add[k]; }); return out; }
        function num(v, fallback) { var n = parseFloat(v); return isNaN(n) ? fallback : n; }
        function intVal(v, fallback) { var n = parseInt(v, 10); return isNaN(n) ? fallback : n; }
        function bool(v) { return v === true || v === 1 || v === '1' || v === 'true' || v === 'on'; }
        function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[c]; }); }
        function cleanKey(v) { return String(v || '').trim().toLowerCase().replace(/[^a-z0-9_\-]+/g, '_').replace(/^[_\-]+|[_\-]+$/g, ''); }
        function csv(arr) { return (arr || []).join(', '); }
        function listFromCsv(v) { return String(v || '').split(',').map(function (x) { return cleanKey(x); }).filter(Boolean); }
        function weightsToText(weights) { return Object.keys(weights || {}).map(function (k) { return k + ':' + weights[k]; }).join(', '); }
        function textToWeights(text) { var out = {}; String(text || '').split(',').forEach(function (part) { var bits = part.split(':'); var key = cleanKey(bits[0]); if (key) out[key] = num(bits.slice(1).join(':').trim(), 0); }); return out; }
        function weightTotal(weights) { var total = 0; Object.keys(weights || {}).forEach(function (k) { total += num(weights[k], 0); }); return Math.round(total * 100) / 100; }
        function setMessage(text, type) { if (!msg) return; msg.textContent = text || ''; msg.classList.toggle('is-error', type === 'error'); msg.classList.toggle('is-success', type === 'success'); }
        var activePolicy = 'participation';
        var dirty = false;
        function humanRule(value) { return String(value || '').replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }); }
        function setSummary(key, value) { var el = page.querySelector('[data-asv-summary="' + key + '"]'); if (el) el.textContent = value == null || value === '' ? '—' : value; }
        function activatePolicyPanel(key, shouldScroll) {
            if (!key) key = 'participation'; activePolicy = key;
            page.querySelectorAll('[data-asv-policy-panel]').forEach(function (panel) { panel.hidden = panel.getAttribute('data-asv-policy-panel') !== key; });
            page.querySelectorAll('[data-asv-policy-nav]').forEach(function (btn) { btn.classList.toggle('is-active', btn.getAttribute('data-asv-policy-nav') === key); });
            var panel = page.querySelector('[data-asv-policy-panel="' + key + '"]'); if (panel && shouldScroll !== false) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            refreshIcons();
        }
        function setDirty(value) {
            dirty = !!value;
            var bar = page.querySelector('[data-asv-savebar]'); if (bar) bar.classList.toggle('is-dirty', dirty);
            var title = page.querySelector('[data-asv-save-state]'); var note = page.querySelector('[data-asv-save-state-note]');
            if (dirty) { if (title) title.textContent = 'Unsaved policy changes'; if (note) note.textContent = 'Review your changes, then save the brand-wide policy defaults.'; }
            else { if (title) title.textContent = 'Policy changes saved'; if (note) note.textContent = 'Published cycle snapshots remain unchanged.'; }
        }
        function renderPolicySummaries() {
            var payload; try { payload = collect(); } catch (e) { return; }
            var a = (payload.visibility_rules || {}).appraisable_rules || {};
            var userTypes = a.include_user_types || [];
            setSummary('participation-users', userTypes.length ? userTypes.map(humanRule).join(', ') : 'None');
            setSummary('participation-service', String(a.minimum_service_days || 0) + ' days');
            setSummary('participation-login', bool(a.require_login_enabled) ? 'Required' : 'Not required');
            setSummary('rating-scale', payload.rating_scale.type === 'rating_10' ? '1–10 rating' : '1–5 rating');
            var defaultProfile = (payload.weightage.profiles || []).filter(function (p) { return p.profile_key === payload.weightage.default_profile_key; })[0];
            setSummary('default-profile', defaultProfile ? (defaultProfile.profile_name || defaultProfile.profile_key) : (payload.weightage.default_profile_key || 'Not selected'));
            var total = ['self_review','manager_review','kra_target','attendance','behavior','hr_calibration'].reduce(function(sum,key){return sum+num(payload.weightage[key],0);},0);
            setSummary('weight-total', (Math.round(total*100)/100) + '%' + (Math.abs(total-100)<=.01 ? ' ✓' : ' ⚠'));
            var at = (payload.visibility_rules || {}).attendance_rules || {};
            setSummary('attendance-mode', bool(at.enabled) ? 'Included in score' : 'Not used');
            setSummary('attendance-missing', bool(at.exclude_when_missing) ? 'Redistribute weight' : 'Keep component');
            setSummary('attendance-max', String(at.max_attendance_score == null ? 100 : at.max_attendance_score) + '%');
            var rr = (payload.visibility_rules || {}).reviewer_rules || {};
            setSummary('reviewer-rule', humanRule(rr.primary_reviewer_rule || 'department_manager'));
            setSummary('self-days', String((payload.reminder_rules || {}).self_review_due_days || 0) + ' days');
            setSummary('manager-days', String((payload.reminder_rules || {}).manager_review_due_days || 0) + ' days');
            var fr = (payload.visibility_rules || {}).final_score_rules || {};
            setSummary('result-source', fr.final_score_source === 'hr_final_rating' ? 'HR final rating' : 'Weighted formula');
            setSummary('publication-rule', bool(fr.publish_requires_finalized) ? 'Finalized required' : 'Publish allowed');
            setSummary('grade-count', String((payload.grade_mapping || []).length) + ' bands');
        }

        function renderListChecks(selector, allowed, selected, disabled) {
            var wrap = page.querySelector('[data-list="' + selector + '"]'); if (!wrap) return;
            wrap.innerHTML = allowed.map(function (key) {
                return '<label class="asv-check"><input type="checkbox" data-list-check="' + esc(selector) + '" value="' + esc(key) + '" ' + ((selected || []).indexOf(key) !== -1 ? 'checked' : '') + (disabled ? ' disabled' : '') + '><span>' + esc(key.replace(/_/g, ' ')) + '</span></label>';
            }).join('');
        }
        function renderAll() {
            if (!schemaReady) return;
            renderEligibility(); renderRating(); renderDefaultWeights(); renderSections(); renderProfiles(); renderRules(); renderGrades(); renderPolicySummaries(); refreshIcons();
        }
        function renderEligibility() {
            var r = settings.visibility_rules.appraisable_rules || {};
            renderListChecks('appraisable.include_user_types', lists.user_types, r.include_user_types || [], !canManage);
            renderListChecks('appraisable.include_employment_types', lists.employment_types, r.include_employment_types || [], !canManage);
            renderListChecks('appraisable.include_employment_stages', lists.employment_stages, r.include_employment_stages || [], !canManage);
            renderListChecks('appraisable.exclude_statuses', lists.exclude_statuses, r.exclude_statuses || [], !canManage);
        }
        function renderRating() {
            var type = settings.rating_scale.type === 'rating_10' ? 'rating_10' : 'rating_5'; var max = type === 'rating_10' ? 10 : 5;
            var select = page.querySelector('[data-scale-type]'); if (select) select.value = type;
            var maxInput = page.querySelector('[data-scale-max]'); if (maxInput) maxInput.value = '1 to ' + max;
            var anchors = normalizeAnchors(settings.rating_scale.anchors || [], max);
            settings.rating_scale.anchors = anchors;
            var body = page.querySelector('[data-rating-anchors]'); if (!body) return;
            body.innerHTML = anchors.map(function (row, i) {
                return '<tr data-anchor-row="' + i + '"><td><strong>' + row.value + '</strong></td><td><input class="asv-input" data-anchor-field="label" value="' + esc(row.label) + '" ' + (!canManage ? 'disabled' : '') + '></td><td><textarea class="asv-textarea" data-anchor-field="description" ' + (!canManage ? 'disabled' : '') + '>' + esc(row.description || '') + '</textarea></td><td><input class="asv-input" type="number" min="0" max="100" step="0.01" data-anchor-field="score_pct" value="' + esc(row.score_pct) + '" ' + (!canManage ? 'disabled' : '') + '></td></tr>';
            }).join('');
        }
        function normalizeAnchors(rows, max) {
            var map = {}; (rows || []).forEach(function (r) { map[intVal(r.value, 0)] = r; });
            var out = []; for (var i = 1; i <= max; i++) { var row = map[i] || {}; out.push({ value: i, label: row.label || (settings.rating_scale.labels && settings.rating_scale.labels[String(i)]) || ('Rating ' + i), description: row.description || '', score_pct: row.score_pct != null ? row.score_pct : Math.round((i / max) * 100) }); }
            return out;
        }
        function renderDefaultWeights() {
            ['self_review','manager_review','kra_target','attendance','behavior','hr_calibration'].forEach(function (key) { var input = page.querySelector('[data-weight="' + key + '"]'); if (input) input.value = settings.weightage[key] != null ? settings.weightage[key] : 0; });
            var sel = page.querySelector('[data-default-profile]'); if (sel) { var profiles = settings.weightage.profiles || []; sel.innerHTML = profiles.map(function (p) { return '<option value="' + esc(p.profile_key) + '">' + esc(p.profile_name || p.profile_key) + '</option>'; }).join(''); sel.value = settings.weightage.default_profile_key || (profiles[0] && profiles[0].profile_key) || ''; }
            updateWeightTotal();
        }
        function updateWeightTotal() { var total = 0; page.querySelectorAll('[data-weight]').forEach(function (input) { total += num(input.value, 0); }); var el = page.querySelector('[data-weight-total]'); if (el) { el.textContent = (Math.round(total * 100) / 100) + '%'; el.classList.toggle('red', Math.abs(total - 100) > .01); } }
        function renderSections() {
            var wrap = page.querySelector('[data-section-list]'); if (!wrap) return;
            var rows = settings.weightage.section_types || [];
            wrap.innerHTML = rows.map(function (row, i) {
                return '<div class="asv-section-row" data-section-row="' + i + '"><div class="asv-grid three"><div class="asv-field"><label>Key</label><input class="asv-input" data-section-field="key" value="' + esc(row.key || '') + '" ' + (!canManage ? 'disabled' : '') + '></div><div class="asv-field"><label>Label</label><input class="asv-input" data-section-field="label" value="' + esc(row.label || '') + '" ' + (!canManage ? 'disabled' : '') + '></div><div class="asv-field"><label>Scoring mode</label><select class="asv-select" data-section-field="scoring_mode" ' + (!canManage ? 'disabled' : '') + '>' + modeOptions(row.scoring_mode) + '</select></div><div class="asv-field"><label>Default weight</label><input class="asv-input" type="number" min="0" max="100" step="0.01" data-section-field="default_weight" value="' + esc(row.default_weight || 0) + '" ' + (!canManage ? 'disabled' : '') + '></div><label class="asv-check"><input type="checkbox" data-section-field="active" ' + (bool(row.active) ? 'checked' : '') + (!canManage ? ' disabled' : '') + '><span>Active section</span></label><div><button type="button" class="asv-btn danger" data-remove-section="' + i + '" ' + (!canManage || rows.length <= 1 ? 'disabled' : '') + '><i data-lucide="trash-2"></i> Remove</button></div></div></div>';
            }).join('');
        }
        function modeOptions(selected) { return ['rating','target_vs_actual','system_score','rating_comment','calibration','text_only'].map(function (m) { return '<option value="' + m + '" ' + (selected === m ? 'selected' : '') + '>' + m.replace(/_/g, ' ') + '</option>'; }).join(''); }
        function renderProfiles() {
            var wrap = page.querySelector('[data-profile-list]'); if (!wrap) return;
            var profiles = settings.weightage.profiles || [];
            wrap.innerHTML = profiles.map(function (p, i) {
                var total = weightTotal(p.weights || {});
                return '<article class="asv-profile-card" data-profile-row="' + i + '"><div class="asv-profile-head"><strong>' + esc(p.profile_name || p.profile_key || 'Profile') + '</strong><span class="asv-chip ' + (Math.abs(total - 100) <= .01 ? 'green' : 'red') + '">Total ' + total + '%</span></div><div class="asv-grid"><div class="asv-field"><label>Profile key</label><input class="asv-input" data-profile-field="profile_key" value="' + esc(p.profile_key || '') + '" ' + (!canManage ? 'disabled' : '') + '></div><div class="asv-field"><label>Profile name</label><input class="asv-input" data-profile-field="profile_name" value="' + esc(p.profile_name || '') + '" ' + (!canManage ? 'disabled' : '') + '></div></div><div class="asv-grid three"><div class="asv-field"><label>User types CSV</label><input class="asv-input" data-profile-field="user_types" value="' + esc(csv((p.applies_to || {}).user_types || [])) + '" ' + (!canManage ? 'disabled' : '') + '></div><div class="asv-field"><label>Employment types CSV</label><input class="asv-input" data-profile-field="employment_types" value="' + esc(csv((p.applies_to || {}).employment_types || [])) + '" ' + (!canManage ? 'disabled' : '') + '></div><div class="asv-field"><label>Stages CSV</label><input class="asv-input" data-profile-field="employment_stages" value="' + esc(csv((p.applies_to || {}).employment_stages || [])) + '" ' + (!canManage ? 'disabled' : '') + '></div></div><div class="asv-field"><label>Weights as key:value pairs</label><textarea class="asv-textarea" data-profile-field="weights" ' + (!canManage ? 'disabled' : '') + '>' + esc(weightsToText(p.weights || {})) + '</textarea></div><div><button type="button" class="asv-btn danger" data-remove-profile="' + i + '" ' + (!canManage || profiles.length <= 1 ? 'disabled' : '') + '><i data-lucide="trash-2"></i> Remove profile</button></div></article>';
            }).join('');
        }
        function renderRules() {
            setRuleValues();
            page.querySelectorAll('[data-reminder]').forEach(function (input) { input.value = settings.reminder_rules[input.getAttribute('data-reminder')] || 0; });
            page.querySelectorAll('[data-reminder-check]').forEach(function (input) { input.checked = bool(settings.reminder_rules[input.getAttribute('data-reminder-check')]); });
        }
        function getRule(path) {
            var v = settings.visibility_rules || {}; var parts = path.split('.');
            if (parts[0] === 'legacy') return v[parts[1]];
            if (parts[0] === 'appraisable') return (v.appraisable_rules || {})[parts[1]];
            if (parts[0] === 'attendance') return (v.attendance_rules || {})[parts[1]];
            if (parts[0] === 'reviewer') return (v.reviewer_rules || {})[parts[1]];
            if (parts[0] === 'result') return (v.final_score_rules || {})[parts[1]];
            return '';
        }
        function setRule(path, value) {
            settings.visibility_rules = settings.visibility_rules || {}; var parts = path.split('.');
            var map = { appraisable: 'appraisable_rules', attendance: 'attendance_rules', reviewer: 'reviewer_rules', result: 'final_score_rules' };
            if (parts[0] === 'legacy') { settings.visibility_rules[parts[1]] = value; return; }
            var key = map[parts[0]]; settings.visibility_rules[key] = settings.visibility_rules[key] || {}; settings.visibility_rules[key][parts[1]] = value;
        }
        function setRuleValues() {
            page.querySelectorAll('[data-rule]').forEach(function (input) { var v = getRule(input.getAttribute('data-rule')); input.value = v != null ? v : ''; });
            page.querySelectorAll('[data-rule-check]').forEach(function (input) { input.checked = bool(getRule(input.getAttribute('data-rule-check'))); });
        }
        function renderGrades() {
            var body = page.querySelector('[data-grade-body]'); if (!body) return;
            var rows = settings.grade_mapping || [];
            body.innerHTML = rows.map(function (row, i) { return '<tr data-grade-row="' + i + '"><td><input class="asv-input" data-grade-field="grade" value="' + esc(row.grade || '') + '" ' + (!canManage ? 'disabled' : '') + '></td><td><input class="asv-input" data-grade-field="label" value="' + esc(row.label || '') + '" ' + (!canManage ? 'disabled' : '') + '></td><td><input class="asv-input" type="number" min="0" max="100" step="0.01" data-grade-field="min_score" value="' + esc(row.min_score || 0) + '" ' + (!canManage ? 'disabled' : '') + '></td><td><input class="asv-input" type="number" min="0" max="100" step="0.01" data-grade-field="max_score" value="' + esc(row.max_score || 0) + '" ' + (!canManage ? 'disabled' : '') + '></td><td><button type="button" class="asv-btn danger" data-remove-grade="' + i + '" ' + (!canManage || rows.length <= 1 ? 'disabled' : '') + '><i data-lucide="trash-2"></i> Remove</button></td></tr>'; }).join('');
        }
        function collect() {
            var anchors = []; var labels = {};
            page.querySelectorAll('[data-anchor-row]').forEach(function (tr) { var i = intVal(tr.getAttribute('data-anchor-row'), 0); var row = settings.rating_scale.anchors[i] || { value: i + 1 }; tr.querySelectorAll('[data-anchor-field]').forEach(function (input) { var key = input.getAttribute('data-anchor-field'); row[key] = key === 'score_pct' ? num(input.value, 0) : input.value.trim(); }); anchors.push(row); labels[String(row.value)] = row.label; });
            var weightage = {};
            page.querySelectorAll('[data-weight]').forEach(function (input) { weightage[input.getAttribute('data-weight')] = num(input.value, 0); });
            var defaultSel = page.querySelector('[data-default-profile]'); weightage.default_profile_key = defaultSel ? defaultSel.value : settings.weightage.default_profile_key;
            weightage.section_types = collectSections(); weightage.profiles = collectProfiles();
            var grades = [];
            page.querySelectorAll('[data-grade-row]').forEach(function (tr) { var row = {}; tr.querySelectorAll('[data-grade-field]').forEach(function (input) { var key = input.getAttribute('data-grade-field'); row[key] = key.indexOf('score') !== -1 ? num(input.value, 0) : input.value.trim(); }); if (row.grade) grades.push(row); });
            var vis = clone(settings.visibility_rules || {});
            page.querySelectorAll('[data-rule]').forEach(function (input) { setRule(input.getAttribute('data-rule'), input.type === 'number' ? num(input.value, 0) : input.value); });
            page.querySelectorAll('[data-rule-check]').forEach(function (input) { setRule(input.getAttribute('data-rule-check'), input.checked ? 1 : 0); });
            vis = clone(settings.visibility_rules || {});
            vis.appraisable_rules = vis.appraisable_rules || {};
            vis.appraisable_rules.include_user_types = checkedList('appraisable.include_user_types');
            vis.appraisable_rules.include_employment_types = checkedList('appraisable.include_employment_types');
            vis.appraisable_rules.include_employment_stages = checkedList('appraisable.include_employment_stages');
            vis.appraisable_rules.exclude_statuses = checkedList('appraisable.exclude_statuses');
            var reminders = {}; page.querySelectorAll('[data-reminder]').forEach(function (input) { reminders[input.getAttribute('data-reminder')] = intVal(input.value, 0); });
            page.querySelectorAll('[data-reminder-check]').forEach(function (input) { reminders[input.getAttribute('data-reminder-check')] = input.checked ? 1 : 0; });
            return { rating_scale: { type: (page.querySelector('[data-scale-type]') || {}).value || 'rating_5', labels: labels, anchors: anchors }, weightage: weightage, grade_mapping: grades, visibility_rules: vis, reminder_rules: reminders };
        }
        function checkedList(key) { var out = []; page.querySelectorAll('[data-list-check="' + key + '"]:checked').forEach(function (input) { out.push(input.value); }); return out; }
        function collectSections() { var out = []; page.querySelectorAll('[data-section-row]').forEach(function (row) { var item = {}; row.querySelectorAll('[data-section-field]').forEach(function (input) { var key = input.getAttribute('data-section-field'); if (key === 'active') item[key] = input.checked ? 1 : 0; else if (key === 'default_weight') item[key] = num(input.value, 0); else item[key] = input.value.trim(); }); if (item.key && item.label) out.push(item); }); return out; }
        function collectProfiles() { var out = []; page.querySelectorAll('[data-profile-row]').forEach(function (row) { var p = { applies_to: {}, weights: {} }; row.querySelectorAll('[data-profile-field]').forEach(function (input) { var key = input.getAttribute('data-profile-field'); if (key === 'user_types' || key === 'employment_types' || key === 'employment_stages') p.applies_to[key] = listFromCsv(input.value); else if (key === 'weights') p.weights = textToWeights(input.value); else p[key] = input.value.trim(); }); if (p.profile_key && p.profile_name) out.push(p); }); return out; }
        function validate(payload) {
            var total = ['self_review','manager_review','kra_target','attendance','behavior','hr_calibration'].reduce(function (sum, key) { return sum + num(payload.weightage[key], 0); }, 0);
            if (Math.abs(total - 100) > .01) return 'Default weightage must total 100%. Current total is ' + total.toFixed(2) + '%.';
            if (!payload.rating_scale.anchors.length) return 'Add rating anchors.';
            if (!payload.weightage.section_types.length) return 'Add at least one section type.';
            if (!payload.weightage.profiles.length) return 'Add at least one weight profile.';
            for (var i = 0; i < payload.weightage.profiles.length; i++) { var pt = weightTotal(payload.weightage.profiles[i].weights || {}); if (Math.abs(pt - 100) > .01) return 'Weight profile "' + (payload.weightage.profiles[i].profile_name || payload.weightage.profiles[i].profile_key) + '" must total 100%. Current total is ' + pt + '%.'; }
            if (!payload.grade_mapping.length) return 'Add at least one grade mapping row.';
            if (num(payload.visibility_rules.promotion_threshold, 0) < num(payload.visibility_rules.pip_threshold, 0)) return 'Promotion threshold must be greater than or equal to PIP threshold.';
            return '';
        }
        function requestJson(url, options) {
            options = options || {}; options.credentials='same-origin'; options.headers=Object.assign({'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},options.headers||{});
            return fetch(appendAuth(url),options).then(function(res){return res.text().then(function(text){var json={};try{json=text?JSON.parse(text):{};}catch(e){}if(!res.ok||json.success===false)throw new Error(json.message||('Request failed '+res.status));return json.data||json;});});
        }
        function renderVersionPanels() {
            function renderRows(rows,type) {
                if(!rows.length)return '<div class="asv-empty">No versioned configuration exists yet. Save the current editor as a new version.</div>';
                return rows.map(function(row){var locked=!!parseInt(row.is_locked||0,10);var name=type==='rating_scale'?(row.scale_name||'Rating Scale'):(row.profile_name||'Weight Profile');return '<div class="asv-version-row"><div class="asv-version-copy"><strong>'+escapeHtml(name)+' · v'+escapeHtml(row.version_no||1)+'</strong><span>'+escapeHtml(locked?'Locked — used by a published cycle':'Editable draft/active version')+' · '+escapeHtml(row.status||'draft')+'</span></div><div class="asv-version-actions"><button type="button" class="asv-btn" data-asv-load-version="'+type+'" data-version-id="'+escapeHtml(row.id||0)+'"><i data-lucide="eye"></i> Load</button>'+(canManage?'<button type="button" class="asv-btn" data-asv-clone-version="'+type+'" data-version-id="'+escapeHtml(row.id||0)+'"><i data-lucide="copy"></i> Clone to Edit</button>':'')+'</div></div>';}).join('');
            }
            var ratingBox=page.querySelector('[data-asv-rating-versions]'),weightBox=page.querySelector('[data-asv-weight-versions]');if(ratingBox)ratingBox.innerHTML=renderRows(catalog.rating_scales||[],'rating_scale');if(weightBox)weightBox.innerHTML=renderRows(catalog.weight_profiles||[],'weight_profile');refreshIcons();
        }
        function loadConfigurationCatalog() {
            if(!endpoints.configuration_data)return;requestJson(endpoints.configuration_data).then(function(data){catalog=data||catalog;renderVersionPanels();}).catch(function(error){setMessage(error.message||'Unable to load configuration versions.','error');});
        }
        function configurationRow(type,id) { var rows=type==='rating_scale'?(catalog.rating_scales||[]):(catalog.weight_profiles||[]);return rows.filter(function(row){return String(row.id)===String(id);})[0]||null; }
        function loadVersionIntoEditor(type,id) {
            var row=configurationRow(type,id);if(!row)return;var config=row.configuration||{};
            if(type==='rating_scale'){settings.rating_scale=deepMerge(settings.rating_scale||{},config);renderRating();setMessage('Rating scale version loaded into the editor. Clone or save a new version before changing a locked policy.','success');}
            else {settings.weightage=deepMerge(settings.weightage||{},config);renderDefaultWeights();renderProfiles();setMessage('Weight profile version loaded into the editor. Clone or save a new version before changing a locked policy.','success');}
            refreshIcons();
        }
        function saveConfigurationVersion(type,cloneId) {
            if(!canManage)return;var payload=collect(),isScale=type==='rating_scale',url=cloneId?(isScale?endpoints.rating_scale_clone:endpoints.weight_profile_clone):(isScale?endpoints.rating_scale_save:endpoints.weight_profile_save);
            if(!url){setMessage('Version endpoint is not configured.','error');return;}
            var body=isScale?{rating_scale_id:cloneId||0,scale_name:'Appraisal Rating Scale',configuration:payload.rating_scale,status:'active'}:{weight_profile_id:cloneId||0,profile_name:'Appraisal Weight Profile',configuration:payload.weightage,status:'active'};
            requestJson(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)}).then(function(){setMessage(cloneId?'Configuration cloned into a new editable version.':'New configuration version saved.','success');loadConfigurationCatalog();}).catch(function(error){setMessage(error.message||'Unable to save configuration version.','error');});
        }

        function appendAuth(url) { var out = new URL(url, window.location.origin); var current = new URLSearchParams(window.location.search || ''); current.forEach(function (value, key) { if (!out.searchParams.has(key) && (key === 'user_id' || key === 'appuser')) out.searchParams.set(key, value); }); return out.toString(); }
        function save() {
            if (!canManage || !schemaReady) return;
            var payload = collect(); var error = validate(payload); if (error) { setMessage(error, 'error'); return; }
            if (!endpoints.settings_save) { setMessage('Missing settings save endpoint.', 'error'); return; }
            if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<i data-lucide="loader-circle"></i> Saving...'; refreshIcons(); }
            fetch(appendAuth(endpoints.settings_save), { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: JSON.stringify(payload) })
                .then(function (res) { return res.text().then(function (text) { var data = {}; try { data = text ? JSON.parse(text) : {}; } catch (e) { data = {}; } if (!res.ok || data.success === false) throw new Error(data.message || ('Save failed with status ' + res.status)); return data; }); })
                .then(function (json) { settings = mergeSettings((json.data && json.data.settings) || payload); renderAll(); setDirty(false); setMessage(json.message || 'Appraisal policy changes saved.', 'success'); var titleEl = page.querySelector('[data-save-title]'); var noteEl = page.querySelector('[data-save-note]'); if (titleEl) titleEl.textContent = 'Settings are configured'; if (noteEl) noteEl.textContent = 'Saved just now. These rules will drive the next appraisal pages.'; if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') window.HRMS_ADMIN.showToast('Appraisal policy changes saved.', 'success'); })
                .catch(function (err) { setMessage(err && err.message ? err.message : 'Unable to save appraisal settings.', 'error'); if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') window.HRMS_ADMIN.showToast(err && err.message ? err.message : 'Unable to save appraisal settings.', 'error'); })
                .finally(function () { if (saveBtn) { saveBtn.disabled = false; saveBtn.innerHTML = '<i data-lucide="save"></i> Save Policy Changes'; refreshIcons(); } });
        }
    page.addEventListener('input', function (e) { if (e.target.matches('[data-weight]')) updateWeightTotal(); if (e.target.matches('input,textarea,select')) { setDirty(true); renderPolicySummaries(); } });
        page.addEventListener('change', function (e) { if (e.target.matches('[data-scale-type]')) { settings.rating_scale = collect().rating_scale; settings.rating_scale.type = e.target.value; renderRating(); refreshIcons(); } if (e.target.matches('input,textarea,select')) { setDirty(true); renderPolicySummaries(); } });
        page.addEventListener('click', function (e) {
            var policyNav = e.target.closest('[data-asv-policy-nav]');
            if (policyNav) { e.preventDefault(); activatePolicyPanel(policyNav.getAttribute('data-asv-policy-nav')); return; }
            var loadVersion=e.target.closest('[data-asv-load-version]'); if(loadVersion){e.preventDefault();loadVersionIntoEditor(loadVersion.getAttribute('data-asv-load-version'),loadVersion.getAttribute('data-version-id'));return;}
            var cloneVersion=e.target.closest('[data-asv-clone-version]'); if(cloneVersion){e.preventDefault();saveConfigurationVersion(cloneVersion.getAttribute('data-asv-clone-version'),parseInt(cloneVersion.getAttribute('data-version-id')||'0',10)||0);return;}
            var saveVersion=e.target.closest('[data-asv-save-version]'); if(saveVersion){e.preventDefault();saveConfigurationVersion(saveVersion.getAttribute('data-asv-save-version'),0);return;}
            if (e.target.closest('[data-asv-save]')) { e.preventDefault(); save(); return; }
            if (e.target.closest('[data-asv-reset]')) { e.preventDefault(); settings = defaults(); renderAll(); setDirty(true); setMessage('Enterprise defaults loaded into the editor. Nothing is saved until you click Save Policy Changes.', 'success'); return; }
            if (e.target.closest('[data-add-section]')) { e.preventDefault(); settings.weightage.section_types = collectSections(); settings.weightage.section_types.push({ key: 'new_section', label: 'New Section', active: 1, default_weight: 0, scoring_mode: 'rating' }); renderSections(); setDirty(true); renderPolicySummaries(); refreshIcons(); return; }
            var removeSection = e.target.closest('[data-remove-section]'); if (removeSection) { e.preventDefault(); settings.weightage.section_types = collectSections(); settings.weightage.section_types.splice(intVal(removeSection.getAttribute('data-remove-section'), 0), 1); renderSections(); setDirty(true); renderPolicySummaries(); refreshIcons(); return; }
            if (e.target.closest('[data-add-profile]')) { e.preventDefault(); settings.weightage.profiles = collectProfiles(); settings.weightage.profiles.push({ profile_key: 'new_profile', profile_name: 'New Profile', applies_to: { user_types: ['employee'], employment_types: ['full_time'], employment_stages: ['confirmed'] }, weights: { kra_target: 35, manager_review: 35, attendance: 10, behavior: 10, hr_calibration: 10 } }); renderProfiles(); renderDefaultWeights(); setDirty(true); renderPolicySummaries(); refreshIcons(); return; }
            var removeProfile = e.target.closest('[data-remove-profile]'); if (removeProfile) { e.preventDefault(); settings.weightage.profiles = collectProfiles(); settings.weightage.profiles.splice(intVal(removeProfile.getAttribute('data-remove-profile'), 0), 1); renderProfiles(); renderDefaultWeights(); setDirty(true); renderPolicySummaries(); refreshIcons(); return; }
            if (e.target.closest('[data-add-grade]')) { e.preventDefault(); settings.grade_mapping = collect().grade_mapping; settings.grade_mapping.push({ grade: 'NEW', label: 'New Grade', min_score: 0, max_score: 0 }); renderGrades(); setDirty(true); renderPolicySummaries(); refreshIcons(); return; }
            var removeGrade = e.target.closest('[data-remove-grade]'); if (removeGrade) { e.preventDefault(); settings.grade_mapping = collect().grade_mapping; settings.grade_mapping.splice(intVal(removeGrade.getAttribute('data-remove-grade'), 0), 1); renderGrades(); setDirty(true); renderPolicySummaries(); refreshIcons(); }
        });
        function refreshIcons() { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }
        renderAll();
        activatePolicyPanel('participation', false);
        setDirty(false);
        loadConfigurationCatalog();
    })();
    </script>
</section>
<?php elseif ($active === 'templates'): ?>
<?php
/**
 * HRMS Appraisals — Form Templates (form-template builder archetype).
 * Questionnaire builder with question bank, sections, and KRA library. PHP 7.4.33 compatible.
 * Scoped under .appraisal-templates-page. Preserves data-aft-* / endpoint contracts.
 */
if (!function_exists('esc')) {
    function esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$canManage = !empty($asuCanManageTemplates);
$baseUrl = function_exists('site_url') ? rtrim(site_url(), '/') : '';
$endpoints = array(
    'data' => $baseUrl . '/hrms/admin/appraisals/templates-data',
    'saveTemplate' => $baseUrl . '/hrms/admin/appraisals/templates/save',
    'cloneTemplate' => $baseUrl . '/hrms/admin/appraisals/templates/clone',
    'saveQuestion' => $baseUrl . '/hrms/admin/appraisals/templates/questions/save',
    'deleteQuestion' => $baseUrl . '/hrms/admin/appraisals/templates/questions/delete',
    'saveQuestionBank' => $baseUrl . '/hrms/admin/appraisals/templates/question-bank/save',
    'addBankToTemplate' => $baseUrl . '/hrms/admin/appraisals/templates/question-bank/add-to-template',
    'saveSection' => $baseUrl . '/hrms/admin/appraisals/templates/sections/save',
    'saveKra' => $baseUrl . '/hrms/admin/appraisals/templates/kra-library/save',
    'addKraToTemplate' => $baseUrl . '/hrms/admin/appraisals/templates/kra-library/add-to-template',
);
?>

<section class="erp-page appraisal-templates-page" data-aft-page data-aft-can-manage="<?= $canManage ? '1' : '0'; ?>" data-aft-endpoints="<?= esc(json_encode($endpoints)); ?>">
    <style>
        .appraisal-templates-page{--aft-panel-h:32rem;gap:1rem;overflow-x:clip}
        .appraisal-templates-page *{min-width:0;box-sizing:border-box}
        .appraisal-templates-page .aft-hero-icon,
        .appraisal-templates-page .aft-kpi-icon,
        .appraisal-templates-page .aft-template-icon,
        .appraisal-templates-page .aft-preview-icon,
        .appraisal-templates-page .aft-question-icon,
        .appraisal-templates-page .aft-rule-icon{display:grid;place-items:center;flex:0 0 auto;border-radius:8px}
        .appraisal-templates-page .aft-hero-icon{width:2.25rem;height:2.25rem;color:var(--ems-blue);background:var(--ems-blue-soft)}
        .appraisal-templates-page .erp-page-hero{align-items:flex-start}
        .appraisal-templates-page .erp-page-hero-copy{display:flex;align-items:flex-start;gap:.875rem}
        .appraisal-templates-page .aft-hero-text{display:grid;gap:.3rem}
        .appraisal-templates-page .aft-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.75rem}
        .appraisal-templates-page .aft-kpi-card{min-height:5.1rem;padding:.8rem .9rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;grid-template-columns:1fr auto;gap:.35rem .65rem;align-items:start}
        .appraisal-templates-page .aft-kpi-card>div{display:grid;gap:.28rem}
        .appraisal-templates-page .aft-kpi-card span{color:var(--ems-muted);font-size:.675rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase}
        .appraisal-templates-page .aft-kpi-card strong{color:var(--ems-text-deep);font-size:1.35rem;font-weight:600;letter-spacing:-.03em;line-height:1}
        .appraisal-templates-page .aft-kpi-card small{grid-column:1/-1;color:var(--ems-muted);font-size:.72rem;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .appraisal-templates-page .aft-kpi-icon{width:2.25rem;height:2.25rem}
        .appraisal-templates-page .aft-kpi-icon.blue{color:var(--ems-blue);background:var(--ems-blue-soft)}
        .appraisal-templates-page .aft-kpi-icon.green{color:var(--ems-green);background:var(--ems-green-soft)}
        .appraisal-templates-page .aft-kpi-icon.orange{color:var(--ems-orange);background:var(--ems-orange-soft)}
        .appraisal-templates-page .aft-kpi-icon.purple{color:var(--ems-purple);background:var(--ems-purple-soft)}
        .appraisal-templates-page .aft-kpi-icon.cyan{color:var(--ems-cyan);background:var(--ems-cyan-soft)}
        .appraisal-templates-page .aft-kpi-icon.red{color:var(--ems-red);background:var(--ems-red-soft)}
        .appraisal-templates-page .aft-rules-strip{padding:.7rem .85rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;gap:.55rem}
        .appraisal-templates-page .aft-rules-strip-head{display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap}
        .appraisal-templates-page .aft-rules-strip-head strong{color:var(--ems-text-deep);font-size:.8rem;font-weight:600}
        .appraisal-templates-page .aft-rules-strip-head p{margin:0;color:var(--ems-muted);font-size:.72rem;font-weight:500}
        .appraisal-templates-page .aft-rules-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.55rem}
        .appraisal-templates-page .aft-rule-box{min-width:0;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);padding:.65rem;display:flex;gap:.55rem;align-items:flex-start}
        .appraisal-templates-page .aft-rule-icon{width:2rem;height:2rem;color:var(--ems-blue);background:var(--ems-blue-soft)}
        .appraisal-templates-page .aft-rule-box strong{display:block;color:var(--ems-text-deep);font-size:.78rem;font-weight:600}
        .appraisal-templates-page .aft-rule-box p{margin:.12rem 0 0;color:var(--ems-muted);font-size:.7rem;font-weight:500;line-height:1.4}
        .appraisal-templates-page .aft-toolbar{display:grid;grid-template-columns:minmax(200px,1.4fr) minmax(140px,.7fr) minmax(150px,.8fr) auto auto;gap:.65rem;align-items:end}
        .appraisal-templates-page .aft-result-count{align-self:end;padding-bottom:.35rem;color:var(--ems-muted);font-size:.75rem;font-weight:600}
        .appraisal-templates-page .aft-workspace{display:grid;grid-template-columns:minmax(300px,.9fr) minmax(0,1.4fr);gap:.875rem;align-items:stretch}
        .appraisal-templates-page .aft-list-card,
        .appraisal-templates-page .aft-preview-card{min-height:var(--aft-panel-h);display:flex;flex-direction:column}
        .appraisal-templates-page .aft-list-card>.erp-card-head,
        .appraisal-templates-page .aft-preview-card>.erp-card-head{flex:0 0 auto}
        .appraisal-templates-page .aft-template-list,
        .appraisal-templates-page .aft-preview-body{min-height:0;flex:1 1 auto;overflow-y:auto;padding-right:.2rem;overscroll-behavior:contain}
        .appraisal-templates-page .aft-template-list{display:grid;align-content:start;gap:.55rem}
        .appraisal-templates-page .aft-template-item{width:100%;text-align:left;padding:.8rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-text-deep);display:grid;gap:.5rem;cursor:pointer;transition:border-color .15s ease,background .15s ease,box-shadow .15s ease}
        .appraisal-templates-page .aft-template-item:hover,
        .appraisal-templates-page .aft-template-item.active{background:var(--ems-surface);border-color:var(--ems-border-focus);box-shadow:var(--ems-shadow-card)}
        .appraisal-templates-page .aft-template-top,
        .appraisal-templates-page .aft-question-top,
        .appraisal-templates-page .aft-preview-headline{display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem}
        .appraisal-templates-page .aft-template-main{display:flex;align-items:flex-start;gap:.6rem;min-width:0}
        .appraisal-templates-page .aft-template-icon,
        .appraisal-templates-page .aft-preview-icon,
        .appraisal-templates-page .aft-question-icon{width:2.25rem;height:2.25rem;color:var(--ems-blue);background:var(--ems-blue-soft)}
        .appraisal-templates-page .aft-template-name,
        .appraisal-templates-page .aft-question-title{color:var(--ems-text-deep);font-size:.86rem;font-weight:600;line-height:1.3;overflow-wrap:anywhere}
        .appraisal-templates-page .aft-template-code,
        .appraisal-templates-page .aft-template-meta,
        .appraisal-templates-page .aft-question-meta,
        .appraisal-templates-page .aft-preview-sub,
        .appraisal-templates-page .aft-help{margin-top:.12rem;color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.4}
        .appraisal-templates-page .aft-template-foot{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center}
        .appraisal-templates-page .aft-template-stats,
        .appraisal-templates-page .aft-preview-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem}
        .appraisal-templates-page .aft-mini-stat,
        .appraisal-templates-page .aft-preview-stat{padding:.55rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:grid;gap:.2rem}
        .appraisal-templates-page .aft-mini-stat span,
        .appraisal-templates-page .aft-preview-stat span{color:var(--ems-muted);font-size:.65rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
        .appraisal-templates-page .aft-mini-stat strong,
        .appraisal-templates-page .aft-preview-stat strong{color:var(--ems-text-deep);font-size:.8rem;font-weight:600}
        .appraisal-templates-page .aft-preview-top-card,
        .appraisal-templates-page .aft-plan-card,
        .appraisal-templates-page .aft-ready-card{padding:.8rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.65rem}
        .appraisal-templates-page .aft-chip-row{display:flex;gap:.35rem;flex-wrap:wrap}
        .appraisal-templates-page .aft-section{margin-top:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}
        .appraisal-templates-page .aft-section-head{padding:.7rem .8rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft);display:flex;justify-content:space-between;gap:.65rem;align-items:center}
        .appraisal-templates-page .aft-section-head strong{color:var(--ems-text-deep);font-size:.8rem;font-weight:600}
        .appraisal-templates-page .aft-question-row{padding:.8rem;border-bottom:1px solid var(--ems-border-light);display:grid;gap:.55rem}
        .appraisal-templates-page .aft-question-row:last-child{border-bottom:0}
        .appraisal-templates-page .aft-question-actions{display:flex;gap:.35rem;flex-wrap:wrap;align-items:center}
        .appraisal-templates-page .aft-state{padding:2rem 1rem;border:1px dashed var(--ems-border-control);border-radius:8px;background:var(--ems-surface-soft);text-align:center;display:grid;gap:.45rem;place-items:center}
        .appraisal-templates-page .aft-state-icon{width:2.35rem;height:2.35rem;border-radius:8px;background:var(--ems-purple-soft);color:var(--ems-purple);display:grid;place-items:center}
        .appraisal-templates-page .aft-state strong{color:var(--ems-text-deep);font-size:.9rem;font-weight:600}
        .appraisal-templates-page .aft-state p{max-width:28rem;margin:0;color:var(--ems-muted);font-size:.78rem;font-weight:500;line-height:1.5}
        .appraisal-templates-page .aft-tabs{display:flex;flex-wrap:wrap;gap:.35rem;margin:.85rem 0 .65rem}
        .appraisal-templates-page .aft-tab{min-height:2.1rem;padding:.35rem .7rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface-soft);color:var(--ems-text-deep);font-size:.76rem;font-weight:600;cursor:pointer}
        .appraisal-templates-page .aft-tab.active{border-color:var(--ems-border-focus);background:var(--ems-blue-soft);color:var(--ems-blue)}
        .appraisal-templates-page .aft-tab-panel[hidden]{display:none!important}
        .appraisal-templates-page .aft-lib-toolbar{display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.55rem}
        .appraisal-templates-page .aft-lib-toolbar p{margin:0;color:var(--ems-muted);font-size:.72rem;font-weight:500}
        .appraisal-templates-page .aft-v3-list{display:grid;gap:.5rem;align-content:start}
        .appraisal-templates-page .aft-v3-item{padding:.7rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);display:grid;gap:.4rem}
        .appraisal-templates-page .aft-v3-item-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem}
        .appraisal-templates-page .aft-v3-item-top strong{color:var(--ems-text-deep);font-size:.8rem;font-weight:600;line-height:1.35}
        .appraisal-templates-page .aft-v3-item p{margin:0;color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.4}
        .appraisal-templates-page .aft-v3-actions{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center}
        .appraisal-templates-page .aft-workflow-strip{padding:.7rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.5rem}
        .appraisal-templates-page .aft-workflow-step{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);display:flex;gap:.55rem;align-items:flex-start}
        .appraisal-templates-page .aft-workflow-step span{width:1.6rem;height:1.6rem;border-radius:5px;display:grid;place-items:center;background:var(--ems-blue-soft);color:var(--ems-primary);font-size:.72rem;font-weight:700;flex:0 0 auto}
        .appraisal-templates-page .aft-workflow-step strong{display:block;color:var(--ems-text-deep);font-size:.75rem;font-weight:600}
        .appraisal-templates-page .aft-workflow-step small{display:block;margin-top:.12rem;color:var(--ems-muted);font-size:.67rem;line-height:1.35;font-weight:500}
        .appraisal-templates-page .aft-ready-list{display:grid;gap:.35rem}
        .appraisal-templates-page .aft-ready-row{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.5rem;align-items:center;padding:.52rem .6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
        .appraisal-templates-page .aft-ready-row>svg{width:15px;height:15px}.appraisal-templates-page .aft-ready-row.is-ok>svg{color:var(--ems-green)}.appraisal-templates-page .aft-ready-row.is-warn>svg{color:var(--ems-orange)}
        .appraisal-templates-page .aft-ready-row strong{display:block;font-size:.72rem;color:var(--ems-text-deep);font-weight:600}.appraisal-templates-page .aft-ready-row small{display:block;margin-top:.1rem;font-size:.66rem;color:var(--ems-muted);font-weight:500}
        .appraisal-templates-page .aft-next-action{padding:.6rem .7rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-blue-soft);display:flex;gap:.5rem;align-items:flex-start;color:var(--ems-text);font-size:.7rem;line-height:1.4}
        .appraisal-templates-page .aft-next-action svg{color:var(--ems-primary);margin-top:.05rem}
        .appraisal-templates-page .aft-question-toolbar{display:grid;grid-template-columns:minmax(0,1fr) minmax(170px,.55fr) auto;gap:.5rem;align-items:center;margin:.65rem 0}
        .appraisal-templates-page .aft-question-search{position:relative}.appraisal-templates-page .aft-question-search>svg{position:absolute;left:.65rem;top:50%;transform:translateY(-50%);color:var(--ems-muted);pointer-events:none}.appraisal-templates-page .aft-question-search .erp-input{padding-left:2rem}
        .appraisal-templates-page .aft-question-summary{display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;justify-content:flex-end}
        .appraisal-templates-page .aft-question-row.is-filtered{display:none!important}
        .appraisal-templates-page .aft-drawer{width:min(780px,100vw)}
        /* Template drawer is intentionally re-parented to <body> while open so it cannot be clipped by the SPA workspace.
           These selectors are deliberately not scoped under .appraisal-templates-page. */
        [data-aft-template-drawer][hidden]{display:none!important}
        [data-aft-template-drawer]{position:fixed!important;inset:0!important;z-index:1200!important;overflow:hidden!important;align-items:stretch!important;justify-content:flex-end!important;padding:0!important}
        [data-aft-template-drawer].open{display:flex!important}
        [data-aft-template-drawer] .aft-template-drawer{width:min(980px,calc(100vw - 20px))!important;max-width:980px!important;height:100dvh!important;max-height:100dvh!important;margin-left:auto!important;border-radius:0!important;border-top:0!important;border-right:0!important;border-bottom:0!important;border-left:1px solid var(--ems-border-card)!important;background:var(--ems-surface)!important;box-shadow:var(--ems-shadow-float,var(--ems-shadow-card))!important;display:grid!important;grid-template-rows:auto minmax(0,1fr) auto!important;overflow:hidden!important;transform:translateX(100%);transition:transform .2s ease}
        [data-aft-template-drawer].open .aft-template-drawer{transform:translateX(0)}
        [data-aft-template-drawer] .aft-template-drawer-head{padding:1rem 1.125rem!important;border-bottom:1px solid var(--ems-border-light)!important;background:var(--ems-surface)!important;display:flex!important;align-items:flex-start!important;justify-content:space-between!important;gap:1rem!important}
        [data-aft-template-drawer] .aft-template-head-copy{display:flex;align-items:flex-start;gap:.75rem;min-width:0}
        [data-aft-template-drawer] .aft-template-head-icon{width:2.25rem;height:2.25rem;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;color:var(--ems-primary);background:var(--ems-blue-soft)}
        [data-aft-template-drawer] .aft-template-eyebrow{display:block;margin-bottom:.15rem;color:var(--ems-primary);font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase}
        [data-aft-template-drawer] .aft-template-drawer-head h3{margin:0;color:var(--ems-text-deep);font-size:1.05rem;font-weight:650;letter-spacing:-.02em}
        [data-aft-template-drawer] .aft-template-drawer-head .erp-card-note{margin:.2rem 0 0;max-width:42rem;color:var(--ems-muted);font-size:.75rem;line-height:1.45}
        [data-aft-template-drawer] .aft-template-form-body{min-height:0!important;overflow-y:auto!important;overflow-x:hidden!important;padding:1rem 1.125rem!important;background:var(--ems-surface-soft)!important;scrollbar-width:thin;scrollbar-color:var(--ems-border-control) transparent}
        [data-aft-template-drawer] .aft-template-form-body::-webkit-scrollbar{width:6px}
        [data-aft-template-drawer] .aft-template-form-body::-webkit-scrollbar-thumb{background:var(--ems-border-control);border-radius:8px}
        [data-aft-template-drawer] .aft-template-form-layout{display:grid;grid-template-columns:minmax(0,1fr) 250px;gap:1rem;align-items:start}
        [data-aft-template-drawer] .aft-template-form-main{display:grid;gap:.8rem;min-width:0}
        [data-aft-template-drawer] .aft-template-stepbar{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.45rem}
        [data-aft-template-drawer] .aft-template-stepbar>span{min-height:3.2rem;padding:.55rem .65rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);display:flex;align-items:center;gap:.55rem}
        [data-aft-template-drawer] .aft-template-stepbar b{width:1.55rem;height:1.55rem;border-radius:5px;display:grid;place-items:center;flex:0 0 auto;color:var(--ems-primary);background:var(--ems-blue-soft);font-size:.7rem}
        [data-aft-template-drawer] .aft-template-stepbar strong{display:block;color:var(--ems-text-deep);font-size:.75rem;font-weight:650}
        [data-aft-template-drawer] .aft-template-stepbar small{display:block;margin-top:.05rem;color:var(--ems-muted);font-size:.65rem;line-height:1.25}
        [data-aft-template-drawer] .aft-template-section{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden;box-shadow:var(--ems-shadow-card)}
        [data-aft-template-drawer] .aft-template-section-head{padding:.75rem .85rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft);display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.65rem;align-items:start}
        [data-aft-template-drawer] .aft-template-section-icon{width:2rem;height:2rem;border-radius:7px;display:grid;place-items:center;color:var(--ems-primary);background:var(--ems-blue-soft)}
        [data-aft-template-drawer] .aft-template-section-head strong{display:block;color:var(--ems-text-deep);font-size:.82rem;font-weight:650}
        [data-aft-template-drawer] .aft-template-section-head p{margin:.12rem 0 0;color:var(--ems-muted);font-size:.7rem;line-height:1.4}
        [data-aft-template-drawer] .aft-template-section-body{padding:.85rem}
        [data-aft-template-drawer] .aft-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.7rem}
        [data-aft-template-drawer] .aft-field-full{grid-column:1/-1}
        [data-aft-template-drawer] .erp-field{display:grid;gap:.32rem;min-width:0}
        [data-aft-template-drawer] .erp-field>label{color:var(--ems-text-deep);font-size:.72rem;font-weight:650}
        [data-aft-template-drawer] .erp-input,[data-aft-template-drawer] .erp-select,[data-aft-template-drawer] .erp-textarea{width:100%;border-radius:6px}
        [data-aft-template-drawer] .erp-textarea{resize:vertical}
        [data-aft-template-drawer] .aft-required{margin-left:.25rem;color:var(--ems-red);font-size:.62rem;font-weight:650}
        [data-aft-template-drawer] .aft-template-field-help{display:block;color:var(--ems-muted);font-size:.66rem;line-height:1.35;font-weight:500}
        [data-aft-template-drawer] .aft-template-scope-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.7rem}
        [data-aft-template-drawer] .aft-picker-title{display:flex;align-items:center;justify-content:space-between;gap:.5rem}
        [data-aft-template-drawer] .aft-picker-count{padding:.18rem .42rem;border-radius:5px;color:var(--ems-primary);background:var(--ems-blue-soft);font-size:.63rem;font-weight:650;white-space:nowrap}
        [data-aft-template-drawer] .aft-picker-help{margin:0 0 .15rem;color:var(--ems-muted);font-size:.66rem;line-height:1.35}
        [data-aft-template-drawer] .aft-native-multi{display:none!important}
        [data-aft-template-drawer] .aft-picker{padding:.55rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.45rem}
        [data-aft-template-drawer] .aft-picker-control{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:.35rem;align-items:center}
        [data-aft-template-drawer] .aft-picker-search-wrap{height:2.15rem;padding:0 .55rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);display:flex;align-items:center;gap:.4rem}
        [data-aft-template-drawer] .aft-picker-search-wrap svg{width:.9rem;height:.9rem;color:var(--ems-muted)}
        [data-aft-template-drawer] .aft-picker-search{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--ems-text-deep);font:inherit;font-size:.73rem}
        [data-aft-template-drawer] .aft-picker-action{height:2.15rem;padding:0 .5rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);color:var(--ems-text-deep);font-size:.68rem;font-weight:650;cursor:pointer}
        [data-aft-template-drawer] .aft-picker-list{max-height:9.5rem;overflow-y:auto;display:grid;gap:.3rem;padding-right:.1rem}
        [data-aft-template-drawer] .aft-picker-row{min-height:2rem;padding:.35rem .45rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:flex;align-items:center;gap:.45rem;color:var(--ems-text-deep);font-size:.72rem;font-weight:500;cursor:pointer}
        [data-aft-template-drawer] .aft-picker-row:hover{border-color:var(--ems-border-control-hover);background:var(--ems-control-hover-bg)}
        [data-aft-template-drawer] .aft-picker-row input{accent-color:var(--ems-primary)}
        [data-aft-template-drawer] .aft-picker-empty{min-height:2.3rem;border:1px dashed var(--ems-border-control);border-radius:6px;display:grid;place-items:center;color:var(--ems-muted);font-size:.7rem}
        [data-aft-template-drawer] .aft-picker-chips{min-height:1.5rem;display:flex;gap:.3rem;flex-wrap:wrap;align-items:center}
        [data-aft-template-drawer] .aft-picker-chip{max-width:100%;padding:.16rem .4rem;border-radius:5px;color:var(--ems-primary);background:var(--ems-blue-soft);display:inline-flex;align-items:center;gap:.25rem;font-size:.65rem;font-weight:650}
        [data-aft-template-drawer] .aft-picker-chip button{border:0;background:transparent;color:inherit;padding:0;display:grid;place-items:center;cursor:pointer}
        [data-aft-template-drawer] .aft-picker-all-note{color:var(--ems-muted);font-size:.66rem}
        [data-aft-template-drawer] .aft-template-subsection{margin-top:.8rem;padding:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}
        [data-aft-template-drawer] .aft-template-subsection-head{margin-bottom:.65rem;display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
        [data-aft-template-drawer] .aft-template-subsection-head strong{display:block;color:var(--ems-text-deep);font-size:.76rem;font-weight:650}
        [data-aft-template-drawer] .aft-template-subsection-head p{margin:.12rem 0 0;color:var(--ems-muted);font-size:.68rem;line-height:1.4}
        [data-aft-template-drawer] .aft-weight-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem}
        [data-aft-template-drawer] .aft-template-weight-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-bottom:.45rem}
        [data-aft-template-drawer] .aft-template-weight-head label{color:var(--ems-text-deep);font-size:.72rem;font-weight:650}
        [data-aft-template-drawer] .aft-template-weight-head strong{color:var(--ems-primary);font-size:.78rem;font-weight:700}
        [data-aft-template-drawer] .aft-template-weight-meter{height:.45rem;margin:.55rem 0 .35rem;border:1px solid var(--ems-border-light);border-radius:5px;background:var(--ems-surface-soft);overflow:hidden}
        [data-aft-template-drawer] .aft-template-weight-meter i{display:block;height:100%;width:0;background:var(--ems-primary-gradient);transition:width .15s ease}
        [data-aft-template-drawer] .aft-template-score-note{margin-top:.75rem}
        [data-aft-template-drawer] .aft-template-summary{position:sticky;top:0;padding:.8rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;gap:.7rem;align-content:start}
        [data-aft-template-drawer] .aft-template-summary-head{display:flex;align-items:flex-start;gap:.55rem;padding-bottom:.6rem;border-bottom:1px solid var(--ems-border-light)}
        [data-aft-template-drawer] .aft-template-summary-icon{width:1.9rem;height:1.9rem;border-radius:7px;display:grid;place-items:center;flex:0 0 auto;color:var(--ems-primary);background:var(--ems-blue-soft)}
        [data-aft-template-drawer] .aft-template-summary-head strong{display:block;color:var(--ems-text-deep);font-size:.78rem;font-weight:650}
        [data-aft-template-drawer] .aft-template-summary-head p{margin:.12rem 0 0;color:var(--ems-muted);font-size:.66rem;line-height:1.35}
        [data-aft-template-drawer] .aft-template-summary-name{color:var(--ems-text-deep);font-size:.95rem;font-weight:650;line-height:1.3;overflow-wrap:anywhere}
        [data-aft-template-drawer] .aft-template-summary-chips{display:flex;gap:.3rem;flex-wrap:wrap}
        [data-aft-template-drawer] .aft-template-summary-list{margin:0;display:grid;gap:.15rem}
        [data-aft-template-drawer] .aft-template-summary-list>div{padding:.48rem 0;border-bottom:1px solid var(--ems-border-light);display:grid;grid-template-columns:1fr auto;gap:.5rem;align-items:start}
        [data-aft-template-drawer] .aft-template-summary-list>div:last-child{border-bottom:0}
        [data-aft-template-drawer] .aft-template-summary-list dt{color:var(--ems-muted);font-size:.67rem;font-weight:550}
        [data-aft-template-drawer] .aft-template-summary-list dd{margin:0;max-width:8.5rem;color:var(--ems-text-deep);font-size:.68rem;font-weight:650;text-align:right;overflow-wrap:anywhere}
        [data-aft-template-drawer] .aft-template-readiness{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:7px;background:var(--ems-surface-soft);display:flex;align-items:flex-start;gap:.5rem}
        [data-aft-template-drawer] .aft-template-readiness>svg{width:1rem;height:1rem;flex:0 0 auto;color:var(--ems-orange);margin-top:.05rem}
        [data-aft-template-drawer] .aft-template-readiness.is-ready{background:var(--ems-green-soft);border-color:var(--ems-green)}
        [data-aft-template-drawer] .aft-template-readiness.is-ready>svg{color:var(--ems-green)}
        [data-aft-template-drawer] .aft-template-readiness strong{display:block;color:var(--ems-text-deep);font-size:.72rem;font-weight:650}
        [data-aft-template-drawer] .aft-template-readiness p{margin:.12rem 0 0;color:var(--ems-muted);font-size:.66rem;line-height:1.4}
        [data-aft-template-drawer] .aft-template-summary-note{padding:.6rem;border-radius:7px;background:var(--ems-blue-soft);display:flex;align-items:flex-start;gap:.45rem;color:var(--ems-muted);font-size:.66rem;line-height:1.4}
        [data-aft-template-drawer] .aft-template-summary-note>svg{width:.9rem;height:.9rem;flex:0 0 auto;color:var(--ems-primary);margin-top:.06rem}
        [data-aft-template-drawer] .aft-template-drawer-foot{padding:.75rem 1.125rem!important;border-top:1px solid var(--ems-border-light)!important;background:var(--ems-surface)!important;display:flex!important;align-items:center!important;justify-content:space-between!important;gap:.75rem!important}
        [data-aft-template-drawer] .aft-template-foot-note{max-width:34rem;display:flex;align-items:flex-start;gap:.45rem;color:var(--ems-muted);font-size:.68rem;line-height:1.35}
        [data-aft-template-drawer] .aft-template-foot-note>svg{width:.9rem;height:.9rem;flex:0 0 auto;color:var(--ems-primary)}
        [data-aft-template-drawer] .aft-template-foot-actions{display:flex;gap:.45rem;align-items:center;flex:0 0 auto}
        body.aft-template-drawer-open{overflow:hidden}
        @media(max-width:920px){[data-aft-template-drawer] .aft-template-form-layout{grid-template-columns:1fr}[data-aft-template-drawer] .aft-template-summary{position:static;order:-1}[data-aft-template-drawer] .aft-template-summary-list{grid-template-columns:repeat(2,minmax(0,1fr));gap:.25rem .75rem}[data-aft-template-drawer] .aft-template-summary-list>div{display:block}[data-aft-template-drawer] .aft-template-summary-list dd{max-width:none;margin-top:.12rem;text-align:left}}
        @media(max-width:680px){[data-aft-template-drawer] .aft-template-drawer{width:100vw!important;max-width:100vw!important}[data-aft-template-drawer] .aft-template-form-body{padding:.75rem!important}[data-aft-template-drawer] .aft-template-stepbar,[data-aft-template-drawer] .aft-template-scope-grid,[data-aft-template-drawer] .aft-form-grid,[data-aft-template-drawer] .aft-weight-grid{grid-template-columns:1fr}[data-aft-template-drawer] .aft-field-full{grid-column:auto}[data-aft-template-drawer] .aft-template-drawer-foot{align-items:stretch!important;flex-direction:column!important}[data-aft-template-drawer] .aft-template-foot-actions{width:100%}[data-aft-template-drawer] .aft-template-foot-actions .erp-btn{flex:1}}
        .appraisal-templates-page .aft-form-section{padding:.85rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.7rem;margin-bottom:.7rem}
        .appraisal-templates-page .aft-form-section h4{margin:0;color:var(--ems-text-deep);font-size:.84rem;font-weight:600}
        .appraisal-templates-page .aft-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}
        .appraisal-templates-page .aft-field-full{grid-column:1/-1}
        .appraisal-templates-page .aft-weight-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.55rem}
        .appraisal-templates-page .aft-check{min-height:2.15rem;padding:.35rem .55rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:flex;align-items:center;gap:.45rem;color:var(--ems-text-deep);font-size:.78rem;font-weight:500}
        .appraisal-templates-page .aft-check input{accent-color:var(--ems-blue)}
        .appraisal-templates-page .aft-hidden{display:none!important}
        .appraisal-templates-page .aft-question-builder-drawer{width:min(1080px,100vw)}
        .appraisal-templates-page .aft-question-builder-layout{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(300px,.72fr);gap:.85rem;align-items:start}
        .appraisal-templates-page .aft-question-config{display:grid;gap:.75rem;min-width:0}
        .appraisal-templates-page .aft-qb-section{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);padding:.8rem;display:grid;gap:.7rem}
        .appraisal-templates-page .aft-qb-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;padding-bottom:.55rem;border-bottom:1px solid var(--ems-border-light)}
        .appraisal-templates-page .aft-qb-section-head>div{display:flex;align-items:center;gap:.5rem;min-width:0}.appraisal-templates-page .aft-qb-section-head>div>span{width:1.55rem;height:1.55rem;border-radius:5px;background:var(--ems-blue-soft);color:var(--ems-blue);display:grid;place-items:center;font-size:.72rem;font-weight:700;flex:0 0 auto}.appraisal-templates-page .aft-qb-section-head strong{font-size:.82rem;color:var(--ems-text-deep);font-weight:650}.appraisal-templates-page .aft-qb-section-head small{font-size:.7rem;color:var(--ems-muted);font-weight:500;line-height:1.35;text-align:right;max-width:48%}
        .appraisal-templates-page .aft-qb-dynamic{display:grid;gap:.65rem;padding-top:.15rem}.appraisal-templates-page .aft-qb-field-note{display:block;margin-top:.28rem;color:var(--ems-muted);font-size:.68rem;font-weight:500;line-height:1.4}.appraisal-templates-page .aft-qb-readonly{min-height:2.5rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);padding:.62rem .7rem;color:var(--ems-muted);font-size:.72rem;line-height:1.4}
        .appraisal-templates-page .aft-question-live-preview{position:sticky;top:0;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);padding:.85rem;display:grid;gap:.75rem;align-content:start;min-height:22rem}
        .appraisal-templates-page .aft-qb-preview-head{display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding-bottom:.55rem;border-bottom:1px solid var(--ems-border-light)}.appraisal-templates-page .aft-qb-preview-head small{font-size:.68rem;color:var(--ems-muted);font-weight:600}
        .appraisal-templates-page .aft-qb-preview-card{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);padding:.8rem;display:grid;gap:.7rem}.appraisal-templates-page .aft-qb-preview-title{display:grid;gap:.22rem}.appraisal-templates-page .aft-qb-preview-title strong{font-size:.84rem;color:var(--ems-text-deep);line-height:1.45}.appraisal-templates-page .aft-qb-preview-title span{font-size:.69rem;color:var(--ems-muted);font-weight:500;line-height:1.4}.appraisal-templates-page .aft-qb-preview-meta{display:flex;gap:.35rem;flex-wrap:wrap}
        .appraisal-templates-page .aft-qb-preview-control{display:grid;gap:.45rem}.appraisal-templates-page .aft-qb-preview-control label{font-size:.69rem;color:var(--ems-muted);font-weight:600}.appraisal-templates-page .aft-qb-preview-radio{display:flex;gap:.4rem;flex-wrap:wrap}.appraisal-templates-page .aft-qb-preview-radio span{min-width:2.35rem;padding:.42rem .55rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface);font-size:.72rem;color:var(--ems-text-deep);font-weight:600;text-align:center}.appraisal-templates-page .aft-qb-preview-input,.appraisal-templates-page .aft-qb-preview-textarea,.appraisal-templates-page .aft-qb-preview-select{width:100%;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-muted);padding:.58rem .65rem;font:inherit;font-size:.73rem}.appraisal-templates-page .aft-qb-preview-textarea{min-height:5.2rem;resize:none}.appraisal-templates-page .aft-qb-preview-target{display:grid;grid-template-columns:1fr 1fr;gap:.45rem}.appraisal-templates-page .aft-qb-preview-target>div{border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);padding:.55rem}.appraisal-templates-page .aft-qb-preview-target span{display:block;font-size:.64rem;color:var(--ems-muted);font-weight:600;text-transform:uppercase}.appraisal-templates-page .aft-qb-preview-target strong{display:block;margin-top:.12rem;font-size:.78rem;color:var(--ems-text-deep)}
        .appraisal-templates-page .aft-qb-preview-note{display:flex;align-items:flex-start;gap:.45rem;padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.68rem;line-height:1.45}.appraisal-templates-page .aft-qb-preview-note svg{width:.9rem;height:.9rem;flex:0 0 auto;color:var(--ems-blue)}
        .appraisal-templates-page .aft-template-list,
        .appraisal-templates-page .aft-preview-body,
        .appraisal-templates-page .aft-picker-list,
        .appraisal-templates-page .aft-drawer .erp-drawer-body{scrollbar-width:thin;scrollbar-color:var(--ems-border-control) transparent}
        .appraisal-templates-page .aft-template-list::-webkit-scrollbar,
        .appraisal-templates-page .aft-preview-body::-webkit-scrollbar,
        .appraisal-templates-page .aft-picker-list::-webkit-scrollbar,
        .appraisal-templates-page .aft-drawer .erp-drawer-body::-webkit-scrollbar{width:6px;height:6px}
        .appraisal-templates-page .aft-template-list::-webkit-scrollbar-thumb,
        .appraisal-templates-page .aft-preview-body::-webkit-scrollbar-thumb,
        .appraisal-templates-page .aft-picker-list::-webkit-scrollbar-thumb,
        .appraisal-templates-page .aft-drawer .erp-drawer-body::-webkit-scrollbar-thumb{background:var(--ems-border-control);border-radius:8px}
        .appraisal-templates-page .aft-picker-field{align-self:stretch}
        .appraisal-templates-page .aft-picker-title{display:flex;align-items:center;justify-content:space-between;gap:.5rem}
        .appraisal-templates-page .aft-picker-count{color:var(--ems-blue);background:var(--ems-blue-soft);border-radius:5px;padding:.18rem .45rem;font-size:.65rem;font-weight:600;white-space:nowrap}
        .appraisal-templates-page .aft-picker-help{margin:.25rem 0 .5rem;color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.4}
        .appraisal-templates-page .aft-native-multi{display:none!important}
        .appraisal-templates-page .aft-picker{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);padding:.625rem;display:grid;gap:.55rem}
        .appraisal-templates-page .aft-picker-control{min-width:0;display:grid;grid-template-columns:1fr auto auto;gap:.45rem;align-items:center}
        .appraisal-templates-page .aft-picker-search-wrap{min-width:0;display:flex;align-items:center;gap:.4rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface-soft);padding:0 .55rem;height:2.25rem}
        .appraisal-templates-page .aft-picker-search-wrap i{width:.9rem;height:.9rem;color:var(--ems-muted);flex:0 0 auto}
        .appraisal-templates-page .aft-picker-search{min-width:0;width:100%;border:0;outline:0;background:transparent;color:var(--ems-text-deep);font:inherit;font-size:.78rem;font-weight:500}
        .appraisal-templates-page .aft-picker-search::placeholder{color:var(--ems-muted)}
        .appraisal-templates-page .aft-picker-action{height:2.25rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-surface-soft);color:var(--ems-text-deep);padding:0 .55rem;font-size:.72rem;font-weight:600;cursor:pointer}
        .appraisal-templates-page .aft-picker-action:hover{border-color:var(--ems-border-control-hover);background:var(--ems-surface)}
        .appraisal-templates-page .aft-picker-list{max-height:11.75rem;overflow-y:auto;display:grid;gap:.4rem;padding-right:.15rem}
        .appraisal-templates-page .aft-picker-row{min-width:0;display:flex;align-items:center;gap:.5rem;min-height:2.3rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);padding:.4rem .55rem;color:var(--ems-text-deep);font-size:.78rem;font-weight:500;cursor:pointer}
        .appraisal-templates-page .aft-picker-row:hover{border-color:var(--ems-border-control-hover);background:var(--ems-surface)}
        .appraisal-templates-page .aft-picker-row input{accent-color:var(--ems-blue);flex:0 0 auto}
        .appraisal-templates-page .aft-picker-row span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .appraisal-templates-page .aft-picker-empty{border:1px dashed var(--ems-border-control);border-radius:6px;background:var(--ems-surface-soft);color:var(--ems-muted);min-height:2.8rem;display:grid;place-items:center;font-size:.78rem;font-weight:500}
        .appraisal-templates-page .aft-picker-chips{min-height:1.75rem;padding-top:.1rem}
        .appraisal-templates-page .aft-picker-chip{display:inline-flex;align-items:center;gap:.25rem;max-width:100%;padding:.18rem .45rem;border-radius:5px;color:var(--ems-blue);background:var(--ems-blue-soft);font-size:.68rem;font-weight:600}
        .appraisal-templates-page .aft-picker-chip button{border:0;background:transparent;color:inherit;padding:0;cursor:pointer;display:inline-grid;place-items:center}
        .appraisal-templates-page .aft-picker-chip i{width:.75rem;height:.75rem}
        .appraisal-templates-page .aft-picker-all-note{color:var(--ems-muted);font-size:.72rem;font-weight:500}
        .appraisal-templates-page .aft-meter{height:.45rem;border:1px solid var(--ems-border-light);border-radius:5px;background:var(--ems-surface);overflow:hidden}
        .appraisal-templates-page .aft-meter i{display:block;height:100%;width:0;border-radius:5px;background:var(--ems-primary-gradient)}
        .appraisal-templates-page .aft-meter.is-warn i{background:var(--ems-orange)}
        .appraisal-templates-page .aft-meter.is-ok i{background:var(--ems-green)}
        @media(max-width:1200px){.appraisal-templates-page .aft-kpi-grid,.appraisal-templates-page .aft-rules-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:1024px){.appraisal-templates-page .aft-workspace{grid-template-columns:1fr}.appraisal-templates-page .aft-toolbar{grid-template-columns:minmax(0,1fr) minmax(0,.8fr) minmax(0,.9fr) auto auto}}
        @media(max-width:900px){.appraisal-templates-page .aft-kpi-grid,.appraisal-templates-page .aft-rules-grid,.appraisal-templates-page .aft-workflow-strip{grid-template-columns:repeat(2,minmax(0,1fr))}.appraisal-templates-page .aft-weight-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:900px){.appraisal-templates-page .aft-question-builder-layout{grid-template-columns:1fr}.appraisal-templates-page .aft-question-live-preview{position:static;min-height:auto}}
        @media(max-width:768px){.appraisal-templates-page .aft-toolbar,.appraisal-templates-page .aft-form-grid,.appraisal-templates-page .aft-template-stats,.appraisal-templates-page .aft-preview-metrics,.appraisal-templates-page .aft-weight-grid,.appraisal-templates-page .aft-question-toolbar{grid-template-columns:1fr}.appraisal-templates-page .aft-question-summary{justify-content:flex-start}.appraisal-templates-page .aft-drawer{width:100vw}.appraisal-templates-page{--aft-panel-h:22rem}}
        @media(max-width:640px){.appraisal-templates-page .aft-kpi-grid,.appraisal-templates-page .aft-rules-grid,.appraisal-templates-page .aft-workflow-strip{grid-template-columns:1fr}.appraisal-templates-page .aft-tab{flex:1 1 calc(50% - .35rem)}}
    </style>

    <header class="erp-page-hero">
        <div class="erp-page-hero-copy">
            <span class="aft-hero-icon"><i data-lucide="clipboard-list"></i></span>
            <div class="aft-hero-text">
                <span class="erp-page-eyebrow">Appraisal setup</span>
                <h2 class="erp-page-title">Form Templates</h2>
                <p class="erp-page-desc">Build appraisal questionnaires, set section weights, target audiences, and reuse questions or KRAs.</p>
            </div>
        </div>
        <div class="erp-page-actions">
            <button type="button" class="erp-btn" data-aft-reload><i data-lucide="refresh-cw"></i> Reload</button>
            <?php if ($canManage): ?>
                <button type="button" class="erp-btn primary" data-aft-new-template><i data-lucide="plus"></i> New Template</button>
            <?php endif; ?>
        </div>
    </header>

    <section class="aft-kpi-grid" data-aft-kpis>
        <article class="aft-kpi-card"><div><span>Total</span><strong>—</strong><small>Configured templates</small></div><em class="aft-kpi-icon blue"><i data-lucide="files"></i></em></article>
        <article class="aft-kpi-card"><div><span>Active</span><strong>—</strong><small>Ready for cycles</small></div><em class="aft-kpi-icon green"><i data-lucide="check-circle-2"></i></em></article>
        <article class="aft-kpi-card"><div><span>Draft</span><strong>—</strong><small>Still being built</small></div><em class="aft-kpi-icon orange"><i data-lucide="file-pen-line"></i></em></article>
        <article class="aft-kpi-card"><div><span>Questions</span><strong>—</strong><small>Across templates</small></div><em class="aft-kpi-icon purple"><i data-lucide="list-checks"></i></em></article>
        <article class="aft-kpi-card"><div><span>Question Bank</span><strong>—</strong><small>Reusable items</small></div><em class="aft-kpi-icon cyan"><i data-lucide="library"></i></em></article>
    </section>

    <section class="aft-rules-strip" aria-label="Settings context">
        <div class="aft-rules-strip-head">
            <div>
                <strong>Settings context</strong>
                <p>Rating anchors, section types, and weight profiles from Appraisal Settings.</p>
            </div>
            <span class="erp-chip blue">Linked</span>
        </div>
        <div class="aft-rules-grid" data-aft-enterprise-rules>
            <div class="aft-rule-box"><span class="aft-rule-icon"><i data-lucide="loader"></i></span><div><strong>Loading rules</strong><p>Reading section types and weight profiles.</p></div></div>
        </div>
    </section>

    <section class="aft-workflow-strip" aria-label="Template workflow">
        <div class="aft-workflow-step"><span>1</span><div><strong>Define template</strong><small>Name, applicability, rating scale and scoring profile.</small></div></div>
        <div class="aft-workflow-step"><span>2</span><div><strong>Build questions</strong><small>Create sections, questions, KRAs and reusable library items.</small></div></div>
        <div class="aft-workflow-step"><span>3</span><div><strong>Validate readiness</strong><small>Check question coverage and weight totals before activation.</small></div></div>
        <div class="aft-workflow-step"><span>4</span><div><strong>Use in cycle</strong><small>Active versions can be selected and are frozen when a cycle launches.</small></div></div>
    </section>

    <form class="erp-toolbar aft-toolbar" data-aft-filter-form>
        <div class="erp-field">
            <label>Search</label>
            <input class="erp-input" type="search" name="q" placeholder="Name, code, description…" autocomplete="off">
        </div>
        <div class="erp-field">
            <label>Status</label>
            <select class="erp-select" name="status">
                <option value="all">All statuses</option>
                <option value="active">Active</option>
                <option value="draft">Draft</option>
                <option value="inactive">Inactive</option>
                <option value="archived">Archived</option>
            </select>
        </div>
        <div class="erp-field">
            <label>Question type</label>
            <select class="erp-select" name="question_type">
                <option value="all">All types</option>
                <option value="rating_5">Rating 1-5</option>
                <option value="rating_10">Rating 1-10</option>
                <option value="text">Text answer</option>
                <option value="yes_no">Yes/No</option>
                <option value="dropdown">Dropdown</option>
                <option value="kra">KRA</option>
                <option value="goal">Goal / Target</option>
                <option value="competency">Competency</option>
                <option value="numeric">Numeric KPI</option>
                <option value="evidence">Evidence Upload Note</option>
                <option value="attendance">Attendance Evidence</option>
                <option value="behavior">Behavior</option>
                <option value="leadership">Leadership</option>
                <option value="manager_only">Manager-only</option>
                <option value="hr_only">HR-only</option>
            </select>
        </div>
        <div class="erp-page-actions">
            <button type="submit" class="erp-btn primary"><i data-lucide="filter"></i> Apply</button>
            <button type="button" class="erp-btn" data-aft-clear><i data-lucide="x"></i> Clear</button>
        </div>
        <div class="aft-result-count" data-aft-count-chip>0 shown</div>
    </form>

    <section class="aft-workspace">
        <article class="erp-card aft-list-card">
            <div class="erp-card-head">
                <div>
                    <h3 class="erp-card-title"><i data-lucide="layers-3"></i> Templates</h3>
                    <p class="erp-card-note">Select a template to configure structure and content.</p>
                </div>
            </div>
            <div class="aft-template-list" data-aft-template-list>
                <?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading templates']); ?>
            </div>
        </article>
        <article class="erp-card aft-preview-card">
            <div class="erp-card-head">
                <div>
                    <h3 class="erp-card-title"><i data-lucide="panel-right"></i> Template workspace</h3>
                    <p class="erp-card-note">Build the appraisal form in one place: questions first, then reusable sections and libraries.</p>
                </div>
                <div class="erp-page-actions">
                    <?php if ($canManage): ?>
                    <button type="button" class="erp-btn" data-aft-edit-template disabled><i data-lucide="pencil"></i> Edit</button>
                    <button type="button" class="erp-btn primary" data-aft-add-question disabled><i data-lucide="plus"></i> Add Question</button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="aft-preview-body" data-aft-preview>
                <div class="aft-state"><span class="aft-state-icon"><i data-lucide="clipboard-list"></i></span><strong>No template selected</strong><p>Create or select a template to open the builder.</p></div>
            </div>
        </article>
    </section>

    <!-- Drawers below; library lists render inside builder tabs -->

    <div class="erp-drawer-overlay aft-template-overlay" data-aft-template-drawer hidden tabindex="-1">
        <aside class="erp-drawer aft-drawer aft-template-drawer" role="dialog" aria-modal="true" aria-labelledby="aft-template-dialog-title">
            <div class="erp-drawer-head aft-template-drawer-head">
                <div class="aft-template-head-copy">
                    <span class="aft-template-head-icon"><i data-lucide="layout-template"></i></span>
                    <div>
                        <span class="aft-template-eyebrow">Appraisal form builder</span>
                        <h3 id="aft-template-dialog-title" data-aft-template-title>New Template</h3>
                        <p class="erp-card-note">Define the form identity, employee scope and scoring plan. Questions are added after the template is saved.</p>
                    </div>
                </div>
                <button type="button" class="erp-icon-btn" data-aft-close-template aria-label="Close template builder"><i data-lucide="x"></i></button>
            </div>

            <form class="erp-drawer-body aft-template-form-body" data-aft-template-form>
                <input type="hidden" name="id">
                <div class="aft-template-form-layout">
                    <div class="aft-template-form-main">
                        <div class="aft-template-stepbar" aria-label="Template setup sections">
                            <span><b>1</b><span><strong>Basics</strong><small>Identity &amp; policy</small></span></span>
                            <span><b>2</b><span><strong>Applicability</strong><small>Who receives it</small></span></span>
                            <span><b>3</b><span><strong>Scoring</strong><small>Weight plan</small></span></span>
                        </div>

                        <section class="aft-template-section" data-aft-template-section="basics">
                            <div class="aft-template-section-head">
                                <span class="aft-template-section-icon"><i data-lucide="file-pen-line"></i></span>
                                <div><strong>Template basics</strong><p>Name this form and choose the rating/scoring policy it will inherit.</p></div>
                                <span class="erp-chip blue">Step 1</span>
                            </div>
                            <div class="aft-template-section-body">
                                <div class="aft-form-grid">
                                    <div class="erp-field aft-field-full">
                                        <label>Template name <span class="aft-required">Required</span></label>
                                        <input class="erp-input" name="template_name" required placeholder="e.g. FY26 Annual Performance Review" autocomplete="off">
                                        <small class="aft-template-field-help">Use a clear name HR and managers can recognize when creating a cycle.</small>
                                    </div>
                                    <div class="erp-field">
                                        <label>Template code</label>
                                        <input class="erp-input" name="template_code" placeholder="Auto-generated when empty" autocomplete="off">
                                    </div>
                                    <div class="erp-field">
                                        <label>Status</label>
                                        <select class="erp-select" name="status"><option value="draft">Draft</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select>
                                        <small class="aft-template-field-help">Keep new forms in Draft until questions and weights are ready.</small>
                                    </div>
                                    <div class="erp-field">
                                        <label>Rating scale</label>
                                        <select class="erp-select" name="rating_scale_type"><option value="rating_5">Rating 1–5</option><option value="rating_10">Rating 1–10</option></select>
                                    </div>
                                    <div class="erp-field">
                                        <label>Weight profile</label>
                                        <select class="erp-select" name="weight_profile_key" data-aft-weight-profile-options></select>
                                    </div>
                                    <div class="erp-field aft-field-full">
                                        <label>Description</label>
                                        <textarea class="erp-textarea" name="description" rows="3" placeholder="Explain when this template should be used and what the review is intended to measure."></textarea>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="aft-template-section" data-aft-template-section="scope">
                            <div class="aft-template-section-head">
                                <span class="aft-template-section-icon"><i data-lucide="users-round"></i></span>
                                <div><strong>Employee applicability</strong><p>Choose which employees are eligible for this form. Blank department/designation scope means all.</p></div>
                                <span class="erp-chip blue">Step 2</span>
                            </div>
                            <div class="aft-template-section-body">
                                <div class="aft-template-scope-grid">
                                    <div class="erp-field aft-picker-field">
                                        <label class="aft-picker-title">Departments <span class="aft-picker-count" data-aft-picker-count="department_ids">All</span></label>
                                        <p class="aft-picker-help">Select departments only when this form is department-specific.</p>
                                        <select class="erp-select aft-native-multi" name="department_ids" multiple data-aft-department-options></select>
                                        <div class="aft-picker" data-aft-picker="department_ids">
                                            <div class="aft-picker-control">
                                                <div class="aft-picker-search-wrap"><i data-lucide="search"></i><input class="aft-picker-search" type="search" data-aft-picker-search="department_ids" placeholder="Search departments..."></div>
                                                <button type="button" class="aft-picker-action" data-aft-picker-all="department_ids">All</button>
                                                <button type="button" class="aft-picker-action" data-aft-picker-clear="department_ids">Clear</button>
                                            </div>
                                            <div class="aft-picker-list" data-aft-picker-list="department_ids"></div>
                                            <div class="aft-chip-row aft-picker-chips" data-aft-picker-chips="department_ids"></div>
                                        </div>
                                    </div>
                                    <div class="erp-field aft-picker-field">
                                        <label class="aft-picker-title">Designations <span class="aft-picker-count" data-aft-picker-count="designation_ids">All</span></label>
                                        <p class="aft-picker-help">Select designations only when this form is role-specific.</p>
                                        <select class="erp-select aft-native-multi" name="designation_ids" multiple data-aft-designation-options></select>
                                        <div class="aft-picker" data-aft-picker="designation_ids">
                                            <div class="aft-picker-control">
                                                <div class="aft-picker-search-wrap"><i data-lucide="search"></i><input class="aft-picker-search" type="search" data-aft-picker-search="designation_ids" placeholder="Search designations..."></div>
                                                <button type="button" class="aft-picker-action" data-aft-picker-all="designation_ids">All</button>
                                                <button type="button" class="aft-picker-action" data-aft-picker-clear="designation_ids">Clear</button>
                                            </div>
                                            <div class="aft-picker-list" data-aft-picker-list="designation_ids"></div>
                                            <div class="aft-chip-row aft-picker-chips" data-aft-picker-chips="designation_ids"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="aft-template-subsection">
                                    <div class="aft-template-subsection-head"><div><strong>Eligibility filters</strong><p>These values must match employee master data or employees can be excluded from cycle eligibility.</p></div><span class="erp-chip orange">Important</span></div>
                                    <div class="aft-form-grid">
                                        <div class="erp-field"><label>User types</label><input class="erp-input" name="user_types" placeholder="employee, brand_admin, contractor"><small class="aft-template-field-help">Comma-separated HRMS user types.</small></div>
                                        <div class="erp-field"><label>Employment types</label><input class="erp-input" name="employee_types" placeholder="full_time, part_time, contract"><small class="aft-template-field-help">Use exact employee master values.</small></div>
                                        <div class="erp-field"><label>Employment stages</label><input class="erp-input" name="employment_stages" placeholder="probation, confirmed, contract_active"><small class="aft-template-field-help">A mismatched stage is a common cause of 0 eligible employees.</small></div>
                                        <div class="erp-field"><label>Job levels / role groups</label><input class="erp-input" name="job_levels" placeholder="staff, senior, lead, manager"><small class="aft-template-field-help">Optional additional targeting.</small></div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="aft-template-section" data-aft-template-section="scoring">
                            <div class="aft-template-section-head">
                                <span class="aft-template-section-icon"><i data-lucide="scale"></i></span>
                                <div><strong>Section weights &amp; scoring</strong><p>Define the template section plan. Published cycles freeze the selected scoring configuration.</p></div>
                                <span class="erp-chip blue">Step 3</span>
                            </div>
                            <div class="aft-template-section-body">
                                <div class="erp-field aft-field-full">
                                    <div class="aft-template-weight-head"><label>Section weightage</label><strong data-aft-template-weight-total>0%</strong></div>
                                    <div class="aft-weight-grid" data-aft-section-weight-grid></div>
                                    <div class="aft-template-weight-meter" aria-hidden="true"><i data-aft-template-weight-bar></i></div>
                                    <small class="aft-template-field-help" data-aft-template-weight-note>Configure the section plan to total 100% before activation.</small>
                                </div>
                                <div class="erp-field aft-template-score-note">
                                    <label>Score formula note</label>
                                    <textarea class="erp-textarea" name="score_formula_note" rows="3" placeholder="Optional note explaining the intended scoring mix or business rule."></textarea>
                                </div>
                            </div>
                        </section>
                    </div>

                    <aside class="aft-template-summary" aria-label="Template setup summary">
                        <div class="aft-template-summary-head">
                            <span class="aft-template-summary-icon"><i data-lucide="clipboard-check"></i></span>
                            <div><strong>Setup summary</strong><p>Live preview of the configuration you are about to save.</p></div>
                        </div>
                        <div class="aft-template-summary-name" data-aft-template-summary-name>Untitled template</div>
                        <div class="aft-template-summary-chips">
                            <span class="erp-chip orange" data-aft-template-summary-status>Draft</span>
                            <span class="erp-chip blue" data-aft-template-summary-rating>Rating 1–5</span>
                        </div>
                        <dl class="aft-template-summary-list">
                            <div><dt>Weight profile</dt><dd data-aft-template-summary-profile>General Staff</dd></div>
                            <div><dt>Departments</dt><dd data-aft-template-summary-departments>All</dd></div>
                            <div><dt>Designations</dt><dd data-aft-template-summary-designations>All</dd></div>
                            <div><dt>Section total</dt><dd data-aft-template-summary-weight>0%</dd></div>
                        </dl>
                        <div class="aft-template-readiness" data-aft-template-summary-readiness>
                            <i data-lucide="circle-alert"></i><div><strong>Draft setup</strong><p>Add a template name and review the section weight total before saving.</p></div>
                        </div>
                        <div class="aft-template-summary-note"><i data-lucide="info"></i><span>Saving creates or updates the template only. Add questions and validate readiness before activating it for a cycle.</span></div>
                    </aside>
                </div>
            </form>

            <div class="erp-drawer-foot aft-template-drawer-foot">
                <div class="aft-template-foot-note"><i data-lucide="shield-check"></i><span>Template changes affect future/editable cycles only; published cycle snapshots remain unchanged.</span></div>
                <div class="aft-template-foot-actions"><button type="button" class="erp-btn" data-aft-close-template>Cancel</button><button type="button" class="erp-btn primary" data-aft-save-template><i data-lucide="save"></i> Save Template</button></div>
            </div>
        </aside>
    </div>

    <div class="erp-drawer-overlay" data-aft-question-drawer hidden>
        <aside class="erp-drawer aft-drawer aft-question-builder-drawer">
            <div class="erp-drawer-head">
                <div>
                    <h3 data-aft-question-title>New Question</h3>
                    <p class="erp-card-note">Choose the question purpose, answer format, audience and scoring context. The preview updates as you configure the question.</p>
                </div>
                <button type="button" class="erp-icon-btn" data-aft-close-question aria-label="Close question builder"><i data-lucide="x"></i></button>
            </div>
            <form class="erp-drawer-body" data-aft-question-form>
                <input type="hidden" name="template_question_id">
                <div class="aft-question-builder-layout">
                    <div class="aft-question-config">
                        <section class="aft-qb-section">
                            <div class="aft-qb-section-head"><div><span>1</span><strong>Placement &amp; purpose</strong></div><small>Where this question belongs and what it measures.</small></div>
                            <div class="aft-form-grid">
                                <div class="erp-field"><label>Section name</label><input class="erp-input" name="section_name" placeholder="KRA / Output" required></div>
                                <div class="erp-field"><label>Section type</label><select class="erp-select" name="section_type" data-aft-section-type-options></select></div>
                                <div class="erp-field">
                                    <label>Question category</label>
                                    <select class="erp-select" name="question_category">
                                        <option value="general">General</option>
                                        <option value="kra">KRA / Goal</option>
                                        <option value="competency">Competency</option>
                                        <option value="behavior">Behavior</option>
                                        <option value="leadership">Leadership</option>
                                        <option value="attendance">Attendance</option>
                                        <option value="development">Development</option>
                                        <option value="manager_feedback">Manager Feedback</option>
                                        <option value="custom">Custom</option>
                                    </select>
                                </div>
                                <div class="erp-field">
                                    <label>Audience</label>
                                    <select class="erp-select" name="audience">
                                        <option value="all">Employee + Manager / Shared</option>
                                        <option value="employee">Employee</option>
                                        <option value="manager">Manager</option>
                                        <option value="hr">HR</option>
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="aft-qb-section">
                            <div class="aft-qb-section-head"><div><span>2</span><strong>Question &amp; answer format</strong></div><small>The answer format controls what employees and managers actually see.</small></div>
                            <div class="aft-form-grid">
                                <div class="erp-field aft-field-full"><label>Question text</label><textarea class="erp-textarea" name="question_text" required placeholder="Ask the exact review question, competency statement or target."></textarea></div>
                                <div class="erp-field aft-field-full"><label>Help text / guidance</label><textarea class="erp-textarea" name="help_text" placeholder="Explain how the user should answer, what good evidence looks like, or how the rating should be interpreted."></textarea></div>
                                <div class="erp-field">
                                    <label>Answer format</label>
                                    <select class="erp-select" name="question_type">
                                        <optgroup label="Recommended formats">
                                            <option value="rating_5">Rating 1-5</option>
                                            <option value="rating_10">Rating 1-10</option>
                                            <option value="text">Text answer</option>
                                            <option value="yes_no">Yes / No</option>
                                            <option value="dropdown">Single choice / Dropdown</option>
                                            <option value="numeric">Numeric KPI</option>
                                            <option value="kra">KRA / Target vs Actual</option>
                                            <option value="goal">Goal / Target</option>
                                            <option value="evidence">Evidence / Attachment Note</option>
                                            <option value="attendance">Attendance Explanation</option>
                                        </optgroup>
                                        <optgroup label="Legacy combined types (kept for compatibility)">
                                            <option value="competency">Competency Rating</option>
                                            <option value="behavior">Behavior Rating</option>
                                            <option value="leadership">Leadership Rating</option>
                                            <option value="manager_only">Manager-only Legacy</option>
                                            <option value="hr_only">HR-only Legacy</option>
                                        </optgroup>
                                    </select>
                                </div>
                                <div class="erp-field"><label>Sort order</label><input class="erp-input" type="number" name="sort_order" min="0" max="9999" step="1" value="0"></div>
                            </div>

                            <div class="aft-qb-dynamic" data-aft-type-panel="rating">
                                <div class="aft-form-grid">
                                    <div class="erp-field"><label>Rating anchor</label><select class="erp-select" name="rating_anchor" data-aft-anchor-options></select></div>
                                    <div class="erp-field"><label>Rating behavior</label><div class="aft-qb-readonly" data-aft-rating-help>Uses the selected rating scale and stores a numeric rating.</div></div>
                                </div>
                            </div>

                            <div class="aft-qb-dynamic" data-aft-type-panel="text">
                                <div class="aft-form-grid">
                                    <div class="erp-field"><label>Response style</label><select class="erp-select" name="response_mode"><option value="long">Long text</option><option value="short">Short text</option></select></div>
                                    <div class="erp-field"><label>Maximum characters</label><input class="erp-input" type="number" name="max_length" min="50" max="5000" step="50" value="2000"></div>
                                </div>
                            </div>

                            <div class="aft-qb-dynamic" data-aft-type-panel="yes_no">
                                <div class="aft-form-grid">
                                    <div class="erp-field"><label>Positive label</label><input class="erp-input" name="yes_label" value="Yes" placeholder="Yes / Completed / Applicable"></div>
                                    <div class="erp-field"><label>Negative label</label><input class="erp-input" name="no_label" value="No" placeholder="No / Not completed / Not applicable"></div>
                                </div>
                            </div>

                            <div class="aft-qb-dynamic" data-aft-type-panel="dropdown">
                                <div class="aft-form-grid">
                                    <div class="erp-field aft-field-full"><label>Choice options</label><textarea class="erp-textarea" name="options_text" placeholder="One option per line&#10;Exceeded target&#10;Met target&#10;Partially met&#10;Not achieved"></textarea><small class="aft-qb-field-note">One option per line. These options are rendered as a real select control in employee and manager reviews.</small></div>
                                    <div class="erp-field aft-field-full"><label>Placeholder</label><input class="erp-input" name="dropdown_placeholder" placeholder="Select an option"></div>
                                </div>
                            </div>

                            <div class="aft-qb-dynamic" data-aft-type-panel="target">
                                <div class="aft-form-grid">
                                    <div class="erp-field"><label>Target label</label><input class="erp-input" name="target_label" placeholder="Monthly output target"></div>
                                    <div class="erp-field"><label>Measurement unit</label><input class="erp-input" name="measurement_unit" placeholder="%, units, days, amount"></div>
                                    <div class="erp-field"><label>Default target value</label><input class="erp-input" name="target_value" placeholder="500"></div>
                                    <div class="erp-field"><label>Comparison direction</label><select class="erp-select" name="numeric_comparison"><option value="higher_better">Higher is better</option><option value="lower_better">Lower is better</option><option value="target_match">Target match</option><option value="informational">Informational only</option></select></div>
                                </div>
                            </div>

                            <div class="aft-qb-dynamic" data-aft-type-panel="evidence">
                                <div class="aft-form-grid">
                                    <div class="erp-field"><label>Evidence response</label><label class="aft-check"><input type="checkbox" name="evidence_note_required" checked> Require an explanation with the evidence</label></div>
                                    <div class="erp-field"><label>File behavior</label><div class="aft-qb-readonly">Uses the existing secure appraisal evidence upload flow (15 MB limit).</div></div>
                                </div>
                            </div>

                            <div class="aft-qb-dynamic" data-aft-type-panel="attendance">
                                <div class="aft-form-grid">
                                    <div class="erp-field"><label>Attendance source</label><select class="erp-select" name="attendance_source"><option value="system">System attendance evidence</option><option value="manual_context">Manual context / explanation</option></select></div>
                                    <div class="erp-field"><label>Employee explanation</label><label class="aft-check"><input type="checkbox" name="attendance_explanation_required"> Require employee explanation</label></div>
                                </div>
                            </div>
                        </section>

                        <section class="aft-qb-section">
                            <div class="aft-qb-section-head"><div><span>3</span><strong>Scoring &amp; response rules</strong></div><small>Weights are template-level question weights; the cycle weight profile remains the authoritative final scoring policy.</small></div>
                            <div class="aft-form-grid">
                                <div class="erp-field"><label>Question weight %</label><input class="erp-input" type="number" name="weight_pct" min="0" max="100" step="0.01" value="0"><small class="aft-qb-field-note">Use 0 for informational questions. Template readiness still checks configured question weights.</small></div>
                                <div class="erp-field"><label>Required</label><label class="aft-check"><input type="checkbox" name="is_required" checked> Required for submission</label></div>
                                <div class="erp-field"><label>Evidence</label><label class="aft-check"><input type="checkbox" name="evidence_required"> Evidence required</label></div>
                                <div class="erp-field"><label>Question Bank</label><label class="aft-check"><input type="checkbox" name="save_to_bank"> Save a reusable copy</label></div>
                                <div class="erp-field aft-field-full"><label>Question bank category</label><input class="erp-input" name="question_bank_category" placeholder="Sales KRA, Production Quality, Leadership..."></div>
                            </div>
                        </section>

                        <section class="aft-qb-section">
                            <div class="aft-qb-section-head"><div><span>4</span><strong>Applicability &amp; visibility</strong></div><small>Optional rules for targeted templates. Leave blank to inherit the template scope.</small></div>
                            <div class="aft-form-grid">
                                <div class="erp-field"><label>Applies to employee types</label><input class="erp-input" name="q_employee_types" placeholder="full_time, contract"></div>
                                <div class="erp-field"><label>Applies to job levels</label><input class="erp-input" name="q_job_levels" placeholder="staff, lead, manager"></div>
                                <div class="erp-field aft-field-full"><label>Visibility condition</label><textarea class="erp-textarea" name="visibility_condition" placeholder="Example: show only when attendance score is below 70 or role group is sales."></textarea></div>
                            </div>
                        </section>
                    </div>

                    <aside class="aft-question-live-preview">
                        <div class="aft-qb-preview-head"><span class="erp-chip blue">Live preview</span><small>Representative rendering</small></div>
                        <div data-aft-question-preview></div>
                        <div class="aft-qb-preview-note"><i data-lucide="info"></i><span>Employee and manager pages use the same answer-format metadata. Legacy question types remain readable for backward compatibility.</span></div>
                    </aside>
                </div>
            </form>
            <div class="erp-drawer-foot"><button type="button" class="erp-btn" data-aft-close-question>Cancel</button><button type="button" class="erp-btn primary" data-aft-save-question><i data-lucide="save"></i> Save Question</button></div>
        </aside>
    </div>

    <div class="erp-drawer-overlay" data-aft-section-drawer hidden>
        <aside class="erp-drawer aft-drawer">
            <div class="erp-drawer-head"><div><h3>Template Section</h3><p class="erp-card-note">Create a reusable section shell for the selected template.</p></div><button type="button" class="erp-icon-btn" data-aft-close-section><i data-lucide="x"></i></button></div>
            <form class="erp-drawer-body" data-aft-section-form>
                <input type="hidden" name="section_id">
                <div class="aft-form-grid">
                    <div class="erp-field"><label>Section name</label><input class="erp-input" name="section_name" required placeholder="KRA / Output"></div>
                    <div class="erp-field"><label>Section type</label><select class="erp-select" name="section_type" data-aft-section-type-options></select></div>
                    <div class="erp-field"><label>Audience</label><select class="erp-select" name="audience"><option value="all">All</option><option value="employee">Employee</option><option value="manager">Manager</option><option value="hr">HR</option></select></div>
                    <div class="erp-field"><label>Weight %</label><input class="erp-input" type="number" name="weight_pct" min="0" max="100" step="0.01" value="0"></div>
                    <div class="erp-field"><label>Scoring mode</label><select class="erp-select" name="scoring_mode"><option value="rating">Rating</option><option value="target_actual">Target vs Actual</option><option value="evidence">Evidence</option><option value="comments_only">Comments only</option></select></div>
                    <div class="erp-field"><label>Sort order</label><input class="erp-input" type="number" name="sort_order" min="0" max="9999" step="1" value="0"></div>
                    <div class="erp-field"><label>Required</label><label class="aft-check"><input type="checkbox" name="is_required" checked> Required section</label></div>
                    <div class="erp-field aft-field-full"><label>Description</label><textarea class="erp-textarea" name="description" placeholder="Explain what this section measures."></textarea></div>
                </div>
            </form>
            <div class="erp-drawer-foot"><button type="button" class="erp-btn" data-aft-close-section>Cancel</button><button type="button" class="erp-btn primary" data-aft-save-section><i data-lucide="save"></i> Save Section</button></div>
        </aside>
    </div>

    <div class="erp-drawer-overlay" data-aft-bank-drawer hidden>
        <aside class="erp-drawer aft-drawer">
            <div class="erp-drawer-head"><div><h3>Question Bank Item</h3><p class="erp-card-note">Create a reusable appraisal question.</p></div><button type="button" class="erp-icon-btn" data-aft-close-bank><i data-lucide="x"></i></button></div>
            <form class="erp-drawer-body" data-aft-bank-form>
                <input type="hidden" name="bank_question_id">
                <div class="aft-form-grid">
                    <div class="erp-field"><label>Section type</label><select class="erp-select" name="section_type" data-aft-section-type-options></select></div>
                    <div class="erp-field"><label>Category</label><input class="erp-input" name="category" placeholder="Production KRA"></div>
                    <div class="erp-field"><label>Question type</label><select class="erp-select" name="question_type"><option value="rating_5">Rating 1-5</option><option value="rating_10">Rating 1-10</option><option value="text">Text answer</option><option value="yes_no">Yes/No</option><option value="dropdown">Dropdown</option><option value="kra">KRA</option><option value="goal">Goal / Target</option><option value="numeric">Numeric KPI</option><option value="attendance">Attendance Evidence</option><option value="behavior">Behavior</option><option value="leadership">Leadership</option><option value="manager_only">Manager-only</option><option value="hr_only">HR-only</option></select></div>
                    <div class="erp-field"><label>Audience</label><select class="erp-select" name="audience"><option value="all">All</option><option value="employee">Employee</option><option value="manager">Manager</option><option value="hr">HR</option></select></div>
                    <div class="erp-field"><label>Default weight %</label><input class="erp-input" type="number" name="default_weight_pct" min="0" max="100" step="0.01" value="0"></div>
                    <div class="erp-field"><label>Evidence</label><label class="aft-check"><input type="checkbox" name="evidence_required"> Evidence required</label></div>
                    <div class="erp-field"><label>Rating anchor</label><select class="erp-select" name="rating_anchor" data-aft-anchor-options></select></div>
                    <div class="erp-field"><label>Measurement unit</label><input class="erp-input" name="measurement_unit" placeholder="%, units, days"></div>
                    <div class="erp-field aft-field-full"><label>Question text</label><textarea class="erp-textarea" name="question_text" required placeholder="Reusable question text"></textarea></div>
                    <div class="erp-field aft-field-full"><label>Help text</label><textarea class="erp-textarea" name="help_text" placeholder="Guidance for reviewers"></textarea></div>
                    <div class="erp-field aft-field-full"><label>Dropdown options</label><textarea class="erp-textarea" name="options_text" placeholder="One option per line"></textarea></div>
                </div>
            </form>
            <div class="erp-drawer-foot"><button type="button" class="erp-btn" data-aft-close-bank>Cancel</button><button type="button" class="erp-btn primary" data-aft-save-bank><i data-lucide="save"></i> Save Bank Question</button></div>
        </aside>
    </div>

    <div class="erp-drawer-overlay" data-aft-kra-drawer hidden>
        <aside class="erp-drawer aft-drawer">
            <div class="erp-drawer-head"><div><h3>KRA / Goal Item</h3><p class="erp-card-note">Create a structured KRA that can be reused in templates.</p></div><button type="button" class="erp-icon-btn" data-aft-close-kra><i data-lucide="x"></i></button></div>
            <form class="erp-drawer-body" data-aft-kra-form>
                <input type="hidden" name="kra_id">
                <div class="aft-form-grid">
                    <div class="erp-field aft-field-full"><label>KRA / Goal name</label><input class="erp-input" name="kra_name" required placeholder="Monthly production output achievement"></div>
                    <div class="erp-field"><label>Target label</label><input class="erp-input" name="target_label" placeholder="Planned vs actual output"></div>
                    <div class="erp-field"><label>Measurement unit</label><input class="erp-input" name="measurement_unit" placeholder="units / month"></div>
                    <div class="erp-field"><label>Default target</label><input class="erp-input" name="default_target_value" placeholder=">= 95% of target"></div>
                    <div class="erp-field"><label>Default weight %</label><input class="erp-input" type="number" name="default_weight_pct" min="0" max="100" step="0.01" value="0"></div>
                    <div class="erp-field"><label>Audience</label><select class="erp-select" name="audience"><option value="employee">Employee</option><option value="all">All</option><option value="manager">Manager</option><option value="hr">HR</option></select></div>
                    <div class="erp-field"><label>Employee types</label><input class="erp-input" name="employee_types" placeholder="full_time, contract"></div>
                    <div class="erp-field"><label>Evidence</label><label class="aft-check"><input type="checkbox" name="evidence_required" checked> Evidence required</label></div>
                </div>
            </form>
            <div class="erp-drawer-foot"><button type="button" class="erp-btn" data-aft-close-kra>Cancel</button><button type="button" class="erp-btn primary" data-aft-save-kra><i data-lucide="save"></i> Save KRA</button></div>
        </aside>
    </div>

    <script>
    (function initAppraisalTemplatesPage() {
        var bootScript = document.currentScript;
        var page = bootScript && bootScript.closest('[data-aft-page]');
        if (!page) {
            console.error('[Appraisals] Templates script could not resolve [data-aft-page] from currentScript.');
            return;
        }
        if (page.__aftInitialized) return;
        page.__aftInitialized = true;
        var canManage = page.getAttribute('data-aft-can-manage') === '1';
        var endpoints = {};
        try { endpoints = JSON.parse(page.getAttribute('data-aft-endpoints') || '{}'); } catch (e) { endpoints = {}; }
        var state = { loading: false, schemaReady: false, enterpriseSchema: { schema_ready: false, missing_tables: [] }, templates: [], selected: null, summary: {}, lookups: { departments: [], designations: [] }, enterpriseConfig: { section_types: [], weight_profiles: [], rating_anchors: [] }, questionBank: [], kraLibrary: [], filters: { q: '', status: 'all', question_type: 'all' }, activeTab: 'structure' };
        var listEl = page.querySelector('[data-aft-template-list]');
        var previewEl = page.querySelector('[data-aft-preview]');
        var countChip = page.querySelector('[data-aft-count-chip]');
        var filterForm = page.querySelector('[data-aft-filter-form]');
        var templateDrawer = page.querySelector('[data-aft-template-drawer]');
        var templateForm = page.querySelector('[data-aft-template-form]');
        var questionDrawer = page.querySelector('[data-aft-question-drawer]');
        var questionForm = page.querySelector('[data-aft-question-form]');
        var sectionDrawer = page.querySelector('[data-aft-section-drawer]');
        var sectionForm = page.querySelector('[data-aft-section-form]');
        var bankDrawer = page.querySelector('[data-aft-bank-drawer]');
        var bankForm = page.querySelector('[data-aft-bank-form]');
        var kraDrawer = page.querySelector('[data-aft-kra-drawer]');
        var kraForm = page.querySelector('[data-aft-kra-form]');
        var addQuestionBtn = page.querySelector('[data-aft-add-question]');
        var editTemplateBtn = page.querySelector('[data-aft-edit-template]');
        page.__aftOpenNewTemplate = function () {
            if (typeof page.__aftOpenNewTemplateImpl === 'function') {
                page.__aftOpenNewTemplateImpl();
                return;
            }
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                window.HRMS_ADMIN.showToast('Template builder is still loading. Please wait a moment and try again.', 'warning');
            }
        };
        function authUrl(url) { var out = new URL(url || '', window.location.origin); var current = new URLSearchParams(window.location.search || ''); current.forEach(function (value, key) { if ((key === 'user_id' || key === 'appuser') && !out.searchParams.has(key)) out.searchParams.set(key, value); }); return out.toString(); }
        function fetchJson(url, options) { options = options || {}; options.credentials = 'same-origin'; options.headers = Object.assign({ 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, options.headers || {}); return fetch(authUrl(url), options).then(function (response) { return response.text().then(function (text) { var data = null; try { data = text ? JSON.parse(text) : {}; } catch (e) { data = null; } if (!response.ok || !data || data.success === false) throw new Error((data && data.message) || ('Request failed with status ' + response.status)); return data.data || {}; }); }); }
        function postJson(url, payload) { return fetchJson(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload || {}) }); }
        function escapeHtml(value) { return String(value == null ? '' : value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;'); }
        function showToast(message, type) { if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') { window.HRMS_ADMIN.showToast(message, type || 'info'); return; } window.alert(message); }
        function refreshIcons() { if (window.lucide) window.lucide.createIcons(); }
        function templateDrawerQuery(selector) {
            return (templateDrawer && templateDrawer.querySelector(selector)) || page.querySelector(selector);
        }
        function templateDrawerQueryAll(selector) {
            var out = Array.prototype.slice.call(page.querySelectorAll(selector));
            if (templateDrawer && !page.contains(templateDrawer)) {
                Array.prototype.forEach.call(templateDrawer.querySelectorAll(selector), function (el) { if (out.indexOf(el) === -1) out.push(el); });
            }
            return out;
        }
        function stateBox(icon, title, message) { return '<div class="aft-state"><span class="aft-state-icon"><i data-lucide="' + escapeHtml(icon) + '"></i></span><strong>' + escapeHtml(title) + '</strong><p>' + escapeHtml(message) + '</p></div>'; }
        function loadTemplates(selectedId) { state.loading = true; renderLoading(); var params = new URLSearchParams(); if (state.filters.q) params.set('q', state.filters.q); if (state.filters.status && state.filters.status !== 'all') params.set('status', state.filters.status); if (state.filters.question_type && state.filters.question_type !== 'all') params.set('question_type', state.filters.question_type); if (selectedId) params.set('template_id', selectedId); var url = endpoints.data + (params.toString() ? '?' + params.toString() : ''); fetchJson(url).then(function (data) { state.loading = false; state.schemaReady = data.schema_ready === true; state.templates = data.templates || []; state.selected = data.selected_template || null; state.summary = data.summary || {}; state.lookups = data.lookups || { departments: [], designations: [] }; state.enterpriseConfig = data.enterprise_config || { section_types: [], weight_profiles: [], rating_anchors: [] }; state.enterpriseSchema = data.enterprise_schema || { schema_ready: false, missing_tables: [] }; state.questionBank = data.question_bank || []; state.kraLibrary = data.kra_library || []; renderAll(); }).catch(function (error) { state.loading = false; renderError(error.message || 'Unable to load templates.'); }); }
        function renderLoading() { if (listEl) listEl.innerHTML = hrmsLoadingHtml('panel', 'Loading templates'); }
        function renderError(message) {
            var msg = message || 'Something went wrong.';
            page.querySelectorAll('[data-aft-kpis] .aft-kpi-card').forEach(function (card) {
                var strong = card.querySelector('strong');
                if (strong) strong.textContent = '—';
                var small = card.querySelector('small');
                if (small) small.textContent = 'Load failed';
            });
            if (listEl) listEl.innerHTML = stateBox('triangle-alert', 'Unable to load templates', msg);
            if (previewEl) previewEl.innerHTML = stateBox('triangle-alert', 'Preview unavailable', 'Fix the loading issue and reload.');
            refreshIcons();
        }
        function renderAll() { renderKpis(); renderEnterpriseRules(); renderLookups(); renderTemplateList(); renderPreview(); renderV3Libraries(); if (templateDrawer && !templateDrawer.hidden) updateTemplateDrawerSummary(); refreshIcons(); }
        function renderKpis() {
            var s = state.summary || {};
            var values = [s.total_templates || 0, s.active_templates || 0, s.draft_templates || 0, s.total_questions || 0, s.bank_questions || 0];
            page.querySelectorAll('[data-aft-kpis] .aft-kpi-card strong').forEach(function (el, index) {
                el.textContent = String(values[index] || 0);
            });
            page.querySelectorAll('[data-aft-kpis] .aft-kpi-card small').forEach(function (el, index) {
                var notes = ['Configured templates', 'Ready for cycles', 'Still being built', 'Across templates', 'Reusable items'];
                el.textContent = notes[index] || '';
            });
        }
        function renderEnterpriseRules() { var box = page.querySelector('[data-aft-enterprise-rules]'); if (!box) return; var sections = state.enterpriseConfig.section_types || []; var profiles = state.enterpriseConfig.weight_profiles || []; var anchors = state.enterpriseConfig.rating_anchors || []; var attendance = state.enterpriseConfig.attendance_rules || {}; box.innerHTML = '<div class="aft-rule-box"><span class="aft-rule-icon"><i data-lucide="blocks"></i></span><div><strong>' + escapeHtml(sections.length) + ' Section Types</strong><p>' + escapeHtml(sections.slice(0, 4).map(function (x) { return x.label || x.key; }).join(', ') || 'Configure in settings') + '</p></div></div>' + '<div class="aft-rule-box"><span class="aft-rule-icon"><i data-lucide="scale"></i></span><div><strong>' + escapeHtml(profiles.length) + ' Weight Profiles</strong><p>' + escapeHtml(profiles.slice(0, 3).map(function (x) { return x.profile_name || x.profile_key; }).join(', ') || 'Default profile') + '</p></div></div>' + '<div class="aft-rule-box"><span class="aft-rule-icon"><i data-lucide="award"></i></span><div><strong>' + escapeHtml(anchors.length) + ' Rating Anchors</strong><p>Attendance ' + (parseInt(attendance.enabled || 0, 10) === 1 ? 'included as evidence' : 'not enabled') + '</p></div></div>'; }
        function renderLookups() { renderSelectOptions('[data-aft-department-options]', state.lookups.departments || [], 'id', 'label'); renderSelectOptions('[data-aft-designation-options]', state.lookups.designations || [], 'id', 'label'); renderSelectOptions('[data-aft-weight-profile-options]', state.enterpriseConfig.weight_profiles || [], 'profile_key', 'profile_name', [{ value: 'general_staff', label: 'General Staff' }]); renderSelectOptions('[data-aft-section-type-options]', state.enterpriseConfig.section_types || [], 'key', 'label', [{ value: 'general', label: 'General' }]); renderAnchorOptions(); renderSectionWeightGrid(); renderPickers(); }
        function pickerOptions(name) { var select = templateForm && templateForm.elements ? templateForm.elements[name] : null; if (!select) return []; return Array.prototype.map.call(select.options || [], function (option) { return { value: String(option.value || ''), label: String(option.textContent || option.value || ''), selected: option.selected === true }; }); }
        function renderPickers() { renderPicker('department_ids'); renderPicker('designation_ids'); }
        function renderPicker(name) {
            var list = templateDrawerQuery('[data-aft-picker-list="' + name + '"]');
            var chips = templateDrawerQuery('[data-aft-picker-chips="' + name + '"]');
            var count = templateDrawerQuery('[data-aft-picker-count="' + name + '"]');
            var search = templateDrawerQuery('[data-aft-picker-search="' + name + '"]');
            var options = pickerOptions(name);
            var selected = options.filter(function (row) { return row.selected; });
            var q = search ? String(search.value || '').toLowerCase().trim() : '';
            var filtered = options.filter(function (row) { return !q || row.label.toLowerCase().indexOf(q) !== -1; });
            if (count) count.textContent = selected.length ? (selected.length + ' selected') : 'All';
            if (list) {
                list.innerHTML = filtered.length ? filtered.map(function (row) {
                    return '<label class="aft-picker-row" title="' + escapeHtml(row.label) + '"><input type="checkbox" data-aft-picker-choice="' + escapeHtml(name) + '" value="' + escapeHtml(row.value) + '" ' + (row.selected ? 'checked' : '') + '><span>' + escapeHtml(row.label) + '</span></label>';
                }).join('') : '<div class="aft-picker-empty">No matching options</div>';
            }
            if (chips) {
                chips.innerHTML = selected.length ? selected.slice(0, 8).map(function (row) {
                    return '<span class="aft-picker-chip"><span>' + escapeHtml(row.label) + '</span><button type="button" data-aft-picker-remove="' + escapeHtml(name) + '" data-aft-picker-value="' + escapeHtml(row.value) + '" aria-label="Remove ' + escapeHtml(row.label) + '"><i data-lucide="x"></i></button></span>';
                }).join('') + (selected.length > 8 ? '<span class="aft-picker-chip">+' + escapeHtml(selected.length - 8) + ' more</span>' : '') : '<span class="aft-picker-all-note">Applies to all when no option is selected.</span>';
            }
            refreshIcons();
        }
        function setPickerSelection(name, values) {
            var select = templateForm && templateForm.elements ? templateForm.elements[name] : null;
            if (!select) return;
            values = (values || []).map(function (v) { return String(v); });
            Array.prototype.forEach.call(select.options || [], function (option) { option.selected = values.indexOf(String(option.value)) !== -1; });
            renderPicker(name);
        }
        function setPickerValue(name, value, selected) {
            var select = templateForm && templateForm.elements ? templateForm.elements[name] : null;
            if (!select) return;
            Array.prototype.forEach.call(select.options || [], function (option) { if (String(option.value) === String(value)) option.selected = selected === true; });
            renderPicker(name);
        }
        function renderSelectOptions(selector, rows, valueKey, labelKey, fallback) { templateDrawerQueryAll(selector).forEach(function (el) { var current = el.value; var all = (rows && rows.length ? rows : (fallback || [])); el.innerHTML = all.map(function (row) { var value = row[valueKey] != null ? row[valueKey] : row.value; var label = row[labelKey] != null ? row[labelKey] : (row.label || value); return '<option value="' + escapeHtml(value) + '">' + escapeHtml(label) + '</option>'; }).join(''); if (current && Array.prototype.some.call(el.options || [], function (o) { return String(o.value) === String(current); })) el.value = current; }); }
        function renderAnchorOptions() { page.querySelectorAll('[data-aft-anchor-options]').forEach(function (el) { var anchors = state.enterpriseConfig.rating_anchors || []; el.innerHTML = '<option value="">Use template default</option>' + anchors.map(function (row) { return '<option value="' + escapeHtml(row.value || row.label) + '">' + escapeHtml((row.value ? row.value + ' - ' : '') + (row.label || 'Anchor')) + '</option>'; }).join(''); }); }
        function renderSectionWeightGrid(template) { var grid = templateDrawerQuery('[data-aft-section-weight-grid]'); if (!grid) return; var weights = template && template.default_weight && template.default_weight.section_weights ? template.default_weight.section_weights : {}; var sections = state.enterpriseConfig.section_types && state.enterpriseConfig.section_types.length ? state.enterpriseConfig.section_types : [{key:'kra_goals',label:'KRA / Goals',default_weight:35},{key:'competency',label:'Competency',default_weight:20},{key:'behavior',label:'Behavior & Discipline',default_weight:10},{key:'attendance',label:'Attendance Evidence',default_weight:10},{key:'manager_feedback',label:'Manager Feedback',default_weight:15},{key:'hr_calibration',label:'HR Calibration',default_weight:10}]; grid.innerHTML = sections.map(function (row) { var value = weights[row.key] != null ? weights[row.key] : (row.default_weight || 0); return '<div class="erp-field"><label>' + escapeHtml(row.label || row.key) + '</label><input class="erp-input" type="number" min="0" max="100" step="0.01" name="section_weight_' + escapeHtml(row.key) + '" value="' + escapeHtml(value) + '"></div>'; }).join(''); }
        function readinessHtml(tpl) {
            var qCount = parseInt(tpl.question_count || 0, 10) || 0;
            var sections = (tpl.sections || []).length;
            var qWeight = parseFloat(tpl.total_weight || 0) || 0;
            var planTotal = parseFloat(tpl.section_plan_total || 0) || 0;
            var status = String(tpl.status || '').toLowerCase();
            var questionWeightOk = qWeight <= 0 || Math.abs(qWeight - 100) < 0.01;
            var planOk = planTotal <= 0 || Math.abs(planTotal - 100) < 0.01;
            var rows = [
                { ok: sections > 0, label: 'Form structure', detail: sections > 0 ? (sections + ' section(s) configured') : 'Create at least one section' },
                { ok: qCount > 0, label: 'Questions', detail: qCount > 0 ? (qCount + ' question(s) configured') : 'Add appraisal questions before cycle use' },
                { ok: questionWeightOk, label: 'Question weights', detail: qWeight > 0 ? ('Total ' + qWeight + '%') : 'No weighted questions; section/profile scoring will apply' },
                { ok: planOk, label: 'Section plan', detail: planTotal > 0 ? ('Total ' + planTotal + '%') : 'Uses the selected scoring profile defaults' },
                { ok: status === 'active', label: 'Template status', detail: status === 'active' ? 'Active and available for cycle selection' : ('Currently ' + (status || 'draft') + '; activate only after review') }
            ];
            var ready = rows.every(function (row) { return row.ok; }) && qCount > 0;
            var nextAction = !sections ? 'Create the form sections first.' : (!qCount ? 'Add the questions employees and managers must complete.' : (!questionWeightOk || !planOk ? 'Fix scoring totals before using this template in a cycle.' : (status !== 'active' ? 'Review the form, then change the template status to Active.' : 'This template is ready to be selected in a new appraisal cycle.')));
            return '<div class="aft-ready-card"><div class="aft-preview-headline"><div><strong>Template readiness</strong><p class="aft-help">A simple launch check before HR uses this form in an appraisal cycle.</p></div><span class="erp-chip ' + (ready ? 'emerald' : 'orange') + '">' + (ready ? 'Ready for cycle' : 'Needs attention') + '</span></div>' +
                '<div class="aft-ready-list">' + rows.map(function (row) { return '<div class="aft-ready-row ' + (row.ok ? 'is-ok' : 'is-warn') + '"><i data-lucide="' + (row.ok ? 'check-circle-2' : 'circle-alert') + '"></i><div><strong>' + escapeHtml(row.label) + '</strong><small>' + escapeHtml(row.detail) + '</small></div><span class="erp-chip ' + (row.ok ? 'green' : 'orange') + '">' + (row.ok ? 'Ready' : 'Check') + '</span></div>'; }).join('') + '</div>' +
                '<div class="aft-next-action"><i data-lucide="arrow-right-circle"></i><span><strong>Next best action:</strong> ' + escapeHtml(nextAction) + '</span></div>' +
                '</div>';
        }
        function renderTemplateList() {
            if (!listEl) return;
            if (!state.schemaReady) {
                listEl.innerHTML = stateBox('database', 'Appraisal schema not ready', 'Run the appraisal workflow schema SQL before creating templates.');
                if (countChip) countChip.textContent = 'Schema pending';
                return;
            }
            if (countChip) countChip.textContent = String(state.templates.length) + ' shown';
            if (!state.templates.length) {
                listEl.innerHTML = stateBox('clipboard-list', 'No templates found', canManage ? 'Create the first appraisal template to continue.' : 'No appraisal templates are available yet.');
                return;
            }
            listEl.innerHTML = state.templates.map(function (tpl) {
                var active = state.selected && parseInt(state.selected.id, 10) === parseInt(tpl.id, 10);
                var qWeight = parseFloat(tpl.total_weight || 0) || 0;
                var weightWarn = qWeight > 0 && Math.abs(qWeight - 100) >= 0.01;
                return '<button type="button" class="aft-template-item ' + (active ? 'active' : '') + '" data-aft-template-id="' + escapeHtml(tpl.id) + '">' +
                    '<div class="aft-template-top"><div class="aft-template-main"><span class="aft-template-icon"><i data-lucide="file-text"></i></span><div>' +
                    '<div class="aft-template-name">' + escapeHtml(tpl.template_name) + '</div>' +
                    '<div class="aft-template-code">' + escapeHtml(tpl.template_code || 'No code') + '</div></div></div>' +
                    '<span class="erp-chip ' + statusClass(tpl.status) + '">' + escapeHtml(tpl.status_label || tpl.status) + '</span></div>' +
                    '<div class="aft-template-foot">' +
                    '<span class="erp-chip slate">' + escapeHtml(tpl.question_count || 0) + ' Q</span>' +
                    '<span class="erp-chip ' + (weightWarn ? 'orange' : 'violet') + '">' + escapeHtml(tpl.total_weight || 0) + '%</span>' +
                    '<span class="erp-chip blue">' + escapeHtml(tpl.used_in_cycles || 0) + ' cycles</span>' +
                    '<span class="erp-chip ' + ((parseInt(tpl.question_count || 0,10)>0 && !weightWarn && String(tpl.status||'').toLowerCase()==='active') ? 'green' : 'orange') + '">' + ((parseInt(tpl.question_count || 0,10)>0 && !weightWarn && String(tpl.status||'').toLowerCase()==='active') ? 'Ready' : 'Needs review') + '</span>' +
                    '</div></button>';
            }).join('');
        }
        function builderTabsHtml() {
            var tabs = [
                { id: 'structure', label: 'Questions' },
                { id: 'sections', label: 'Sections' },
                { id: 'bank', label: 'Question Bank' },
                { id: 'kra', label: 'KRA Library' }
            ];
            return '<div class="aft-tabs" role="tablist">' + tabs.map(function (t) {
                return '<button type="button" class="aft-tab ' + (state.activeTab === t.id ? 'active' : '') + '" data-aft-tab="' + t.id + '">' + escapeHtml(t.label) + '</button>';
            }).join('') + '</div>';
        }
        function renderPreview() {
            if (!previewEl) return;
            var tpl = state.selected;
            if (!tpl) {
                previewEl.innerHTML = stateBox('clipboard-list', 'No template selected', 'Create or select a template to open the builder.');
                updatePreviewButtons(false);
                return;
            }
            updatePreviewButtons(true);
            var html = '';
            html += '<div class="aft-preview-top-card"><div class="aft-preview-headline"><div class="aft-template-main"><span class="aft-preview-icon"><i data-lucide="clipboard-check"></i></span><div><div class="aft-template-name">' + escapeHtml(tpl.template_name || 'Template') + '</div><div class="aft-preview-sub">' + escapeHtml(tpl.template_code || '') + (tpl.description ? ' · ' + escapeHtml(tpl.description) : '') + '</div></div></div><span class="erp-chip ' + statusClass(tpl.status) + '">' + escapeHtml(tpl.status_label || tpl.status) + '</span></div>' + (tpl.is_locked ? '<div class="aft-rules-strip"><div class="aft-rules-strip-head"><div><strong>' + escapeHtml(tpl.lock_reason || 'Locked template') + '</strong><p>Published cycles retain this immutable version.</p></div>' + (canManage ? '<button type="button" class="erp-btn primary" data-aft-clone-template="' + escapeHtml(tpl.id) + '"><i data-lucide="copy"></i> Clone to edit</button>' : '') + '</div></div>' : '');
            html += '<div class="aft-preview-metrics"><span class="aft-preview-stat"><span>Sections</span><strong>' + escapeHtml((tpl.sections || []).length) + '</strong></span><span class="aft-preview-stat"><span>Questions</span><strong>' + escapeHtml(tpl.question_count || 0) + '</strong></span><span class="aft-preview-stat"><span>Q Weight</span><strong>' + escapeHtml(tpl.total_weight || 0) + '%</strong></span></div>';
            html += '<div class="aft-chip-row"><span class="erp-chip blue">Profile: ' + escapeHtml(tpl.weight_profile_label || 'General Staff') + '</span><span class="erp-chip violet">Plan ' + escapeHtml(tpl.section_plan_total || 0) + '%</span>' + appliesChips(tpl.applies_to || {}) + '</div></div>';
            html += readinessHtml(tpl);
            html += renderSectionPlan(tpl);
            html += builderTabsHtml();
            html += '<div class="aft-tab-panel" data-aft-tab-panel="structure" ' + (state.activeTab === 'structure' ? '' : 'hidden') + '>';
            html += '<div class="aft-question-toolbar"><label class="aft-question-search"><i data-lucide="search"></i><input class="erp-input" type="search" data-aft-question-search placeholder="Search questions, sections or type…"></label><select class="erp-select" data-aft-question-audience><option value="all">All audiences</option><option value="employee">Employee</option><option value="manager">Manager</option><option value="hr">HR</option><option value="all_roles">Shared / all</option></select><div class="aft-question-summary"><span class="erp-chip blue" data-aft-question-visible-count>' + escapeHtml(tpl.question_count || 0) + ' shown</span>' + (canManage && !tpl.is_locked ? '<button type="button" class="erp-btn primary" data-aft-add-question><i data-lucide="plus"></i> Add Question</button>' : '') + '</div></div>';
            if (!tpl.sections || !tpl.sections.length) {
                html += stateBox('list-plus', 'No questions yet', canManage ? 'Add sections and questions before activating this template.' : 'Questions have not been added to this template yet.');
            } else {
                (tpl.sections || []).forEach(function (section) {
                    html += '<section class="aft-section"><div class="aft-section-head"><strong>' + escapeHtml(section.section_name || 'General') + '</strong><span class="erp-chip blue">' + escapeHtml(section.question_count || 0) + ' questions · ' + escapeHtml(section.total_weight || 0) + '%</span></div>';
                    (section.questions || []).forEach(function (q) {
                        var meta = q.meta || {};
                        html += '<article class="aft-question-row" data-aft-question-id="' + escapeHtml(q.template_question_id) + '" data-aft-question-search-text="' + escapeHtml((q.question_text || '') + ' ' + (q.section_name || '') + ' ' + (q.question_type_label || '') + ' ' + (meta.question_category || '') + ' ' + (q.section_type_label || meta.section_type || '')) + '" data-aft-question-audience-value="' + escapeHtml(q.audience || 'all') + '"><div class="aft-question-top"><div class="aft-template-main"><span class="aft-question-icon"><i data-lucide="circle-help"></i></span><div><div class="aft-question-title">' + escapeHtml(q.question_text) + '</div><div class="aft-question-meta">' + escapeHtml(meta.question_category ? String(meta.question_category).replace(/_/g, ' ') : q.question_type_label) + ' · ' + escapeHtml(q.question_type_label) + ' · ' + escapeHtml(q.audience_label) + ' · ' + escapeHtml(q.section_type_label || meta.section_type || 'General') + ' · Sort ' + escapeHtml(q.sort_order) + '</div></div></div><span class="erp-chip ' + (q.is_required ? 'orange' : 'slate') + '">' + (q.is_required ? 'Required' : 'Optional') + '</span></div><div class="aft-question-actions"><span class="erp-chip violet">Weight ' + escapeHtml(q.weight_pct || 0) + '%</span>';
                        if (q.evidence_required || meta.evidence_required) html += '<span class="erp-chip orange">Evidence</span>';
                        if (meta.rating_anchor) html += '<span class="erp-chip blue">Anchor ' + escapeHtml(meta.rating_anchor) + '</span>';
                        if (meta.question_bank_category) html += '<span class="erp-chip cyan">' + escapeHtml(meta.question_bank_category) + '</span>';
                        if (q.options && q.options.length) html += '<span class="erp-chip cyan">' + escapeHtml(q.options.length) + ' options</span>';
                        if (canManage) {
                            html += '<button type="button" class="erp-btn ghost" data-aft-edit-question="' + escapeHtml(q.template_question_id) + '"><i data-lucide="pencil"></i> Edit</button><button type="button" class="erp-btn ghost" data-aft-delete-question="' + escapeHtml(q.template_question_id) + '"><i data-lucide="trash-2"></i> Remove</button>';
                        }
                        html += '</div>';
                        if (meta.help_text) html += '<div class="aft-question-meta">Guidance: ' + escapeHtml(meta.help_text) + '</div>';
                        html += '</article>';
                    });
                    html += '</section>';
                });
            }
            html += '</div>';
            html += '<div class="aft-tab-panel" data-aft-tab-panel="sections" ' + (state.activeTab === 'sections' ? '' : 'hidden') + '><div class="aft-lib-toolbar"><p>Define the form structure used to group questions and scoring sections.</p>' + (canManage ? '<button type="button" class="erp-btn" data-aft-new-section><i data-lucide="plus"></i> Section</button>' : '') + '</div><div class="aft-v3-list" data-aft-section-list></div></div>';
            html += '<div class="aft-tab-panel" data-aft-tab-panel="bank" ' + (state.activeTab === 'bank' ? '' : 'hidden') + '><div class="aft-lib-toolbar"><p>Reuse approved questions instead of recreating common review prompts.</p>' + (canManage ? '<button type="button" class="erp-btn" data-aft-new-bank><i data-lucide="plus"></i> New</button>' : '') + '</div><div class="aft-v3-list" data-aft-bank-list></div></div>';
            html += '<div class="aft-tab-panel" data-aft-tab-panel="kra" ' + (state.activeTab === 'kra' ? '' : 'hidden') + '><div class="aft-lib-toolbar"><p>Reuse measurable KRAs and goals for target-versus-actual performance reviews.</p>' + (canManage ? '<button type="button" class="erp-btn" data-aft-new-kra><i data-lucide="plus"></i> New</button>' : '') + '</div><div class="aft-v3-list" data-aft-kra-list></div></div>';
            previewEl.innerHTML = html;
        }
        function renderSectionPlan(tpl) {
            var plan = tpl.section_plan || [];
            if (!plan.length) return '';
            var html = '<div class="aft-plan-card"><div class="erp-card-head"><div><h3 class="erp-card-title"><i data-lucide="pie-chart"></i> Section plan</h3><p class="erp-card-note">Weight plan for this template (from settings profile, adjusted per template).</p></div></div><div class="aft-template-stats">';
            plan.slice(0, 9).forEach(function (row) {
                html += '<span class="aft-mini-stat"><span>' + escapeHtml(row.label || row.key) + '</span><strong>' + escapeHtml(row.weight || 0) + '%</strong></span>';
            });
            html += '</div></div>';
            return html;
        }
        function appliesChips(applies) { var parts = []; if (applies.department_ids && applies.department_ids.length) parts.push('Departments ' + applies.department_ids.length); if (applies.designation_ids && applies.designation_ids.length) parts.push('Designations ' + applies.designation_ids.length); if (applies.user_types && applies.user_types.length) parts.push('Users ' + applies.user_types.join(', ')); if (applies.employee_types && applies.employee_types.length) parts.push('Types ' + applies.employee_types.join(', ')); return parts.map(function (p) { return '<span class="erp-chip slate">' + escapeHtml(p) + '</span>'; }).join(''); }
        function updatePreviewButtons(enabled) { var locked=!!(state.selected&&state.selected.is_locked); if(addQuestionBtn) addQuestionBtn.disabled=!enabled||!canManage||locked; if(editTemplateBtn){editTemplateBtn.disabled=!enabled||!canManage||locked; editTemplateBtn.title=locked?(state.selected.lock_reason||'Clone to edit this locked template'):'';} }
        function statusClass(status) { status = String(status || '').toLowerCase(); if (status === 'active') return 'emerald'; if (status === 'draft') return 'orange'; if (status === 'archived') return 'slate'; if (status === 'inactive') return 'red'; return 'blue'; }
        function selectedTemplateId() { return state.selected ? parseInt(state.selected.id, 10) || 0 : 0; }

        function renderV3Libraries() {
            renderQuestionBankList();
            renderKraList();
            renderTemplateSectionList();
        }
        function renderQuestionBankList() {
            var el = page.querySelector('[data-aft-bank-list]');
            if (!el) return;
            if (!state.enterpriseSchema || state.enterpriseSchema.schema_ready !== true) { el.innerHTML = stateBox('database', 'Question library unavailable', 'Reusable question data could not be loaded. Contact your system administrator if this persists.'); return; }
            var rows = state.questionBank || [];
            if (!rows.length) { el.innerHTML = stateBox('library', 'Question bank is empty', canManage ? 'Create reusable questions or save a template question into the bank.' : 'No reusable questions are available yet.'); return; }
            el.innerHTML = rows.map(function (row) { return '<article class="aft-v3-item"><div class="aft-v3-item-top"><strong>' + escapeHtml(row.question_text || 'Question') + '</strong><span class="erp-chip blue">' + escapeHtml(row.question_type_label || row.question_type || 'Text') + '</span></div><p>' + escapeHtml((row.category || row.section_type_label || 'General') + ' · ' + (row.audience_label || row.audience || 'All') + ' · Weight ' + (row.default_weight_pct || 0) + '%') + '</p><div class="aft-v3-actions">' + (row.evidence_required ? '<span class="erp-chip orange">Evidence</span>' : '') + (canManage ? '<button type="button" class="erp-btn ghost" data-aft-bank-add="' + escapeHtml(row.id) + '"><i data-lucide="plus"></i> Add to template</button>' : '') + '</div></article>'; }).join('');
        }
        function renderKraList() {
            var el = page.querySelector('[data-aft-kra-list]');
            if (!el) return;
            if (!state.enterpriseSchema || state.enterpriseSchema.schema_ready !== true) { el.innerHTML = stateBox('database', 'KRA library unavailable', 'Reusable KRA data could not be loaded. Contact your system administrator if this persists.'); return; }
            var rows = state.kraLibrary || [];
            if (!rows.length) { el.innerHTML = stateBox('target', 'KRA library is empty', canManage ? 'Create reusable goals to standardize target vs actual reviews.' : 'No reusable KRA goals are available yet.'); return; }
            el.innerHTML = rows.map(function (row) { return '<article class="aft-v3-item"><div class="aft-v3-item-top"><strong>' + escapeHtml(row.kra_name || 'KRA Goal') + '</strong><span class="erp-chip violet">' + escapeHtml(row.default_weight_pct || 0) + '%</span></div><p>' + escapeHtml((row.target_label || 'Target') + ': ' + (row.default_target_value || 'Not set') + (row.measurement_unit ? ' · ' + row.measurement_unit : '')) + '</p><div class="aft-v3-actions">' + (row.evidence_required ? '<span class="erp-chip orange">Evidence</span>' : '') + (canManage ? '<button type="button" class="erp-btn ghost" data-aft-kra-add="' + escapeHtml(row.id) + '"><i data-lucide="plus"></i> Add to template</button>' : '') + '</div></article>'; }).join('');
        }
        function renderTemplateSectionList() {
            var el = page.querySelector('[data-aft-section-list]');
            if (!el) return;
            if (!state.enterpriseSchema || state.enterpriseSchema.schema_ready !== true) { el.innerHTML = stateBox('database', 'Section builder unavailable', 'Template section data could not be loaded. Contact your system administrator if this persists.'); return; }
            if (!state.selected) { el.innerHTML = stateBox('clipboard-list', 'No template selected', 'Select a template to manage its section structure.'); return; }
            var rows = state.selected.sections || [];
            if (!rows.length) { el.innerHTML = stateBox('layout-list', 'No sections yet', canManage ? 'Create section shells before adding questions.' : 'This template has no sections yet.'); return; }
            el.innerHTML = rows.map(function (row) { return '<article class="aft-v3-item"><div class="aft-v3-item-top"><strong>' + escapeHtml(row.section_name || 'Section') + '</strong><span class="erp-chip blue">' + escapeHtml(row.weight_pct || row.total_weight || 0) + '%</span></div><p>' + escapeHtml((row.section_type_label || row.section_type || 'General') + ' · ' + (row.audience || 'all') + ' · ' + (row.question_count || 0) + ' questions') + '</p></article>'; }).join('');
        }
        function openSectionDrawer() { if (!canManage || !sectionDrawer || !sectionForm || !selectedTemplateId()) { showToast('Select a template first.', 'warning'); return; } sectionForm.reset(); sectionForm.elements.section_type.value = firstSectionType(); sectionForm.elements.audience.value = 'all'; sectionForm.elements.scoring_mode.value = 'rating'; sectionForm.elements.is_required.checked = true; openDrawer(sectionDrawer); }
        function openBankDrawer() { if (!canManage || !bankDrawer || !bankForm) return; bankForm.reset(); bankForm.elements.section_type.value = firstSectionType(); bankForm.elements.question_type.value = 'rating_5'; bankForm.elements.audience.value = 'all'; if (bankForm.elements.rating_anchor) bankForm.elements.rating_anchor.value = ''; openDrawer(bankDrawer); }
        function openKraDrawer() { if (!canManage || !kraDrawer || !kraForm) return; kraForm.reset(); kraForm.elements.audience.value = 'employee'; kraForm.elements.evidence_required.checked = true; openDrawer(kraDrawer); }
        function sectionPayload() { var fd = new FormData(sectionForm); return { template_id: selectedTemplateId(), section_id: fd.get('section_id') || 0, section_name: fd.get('section_name') || '', section_type: fd.get('section_type') || 'general', audience: fd.get('audience') || 'all', weight_pct: fd.get('weight_pct') || 0, scoring_mode: fd.get('scoring_mode') || 'rating', sort_order: fd.get('sort_order') || 0, is_required: sectionForm.elements.is_required.checked ? 1 : 0, description: fd.get('description') || '' }; }
        function bankPayload() { var fd = new FormData(bankForm); return { bank_question_id: fd.get('bank_question_id') || 0, section_type: fd.get('section_type') || 'general', category: fd.get('category') || '', question_type: fd.get('question_type') || 'text', audience: fd.get('audience') || 'all', default_weight_pct: fd.get('default_weight_pct') || 0, evidence_required: bankForm.elements.evidence_required.checked ? 1 : 0, rating_anchor: fd.get('rating_anchor') || '', measurement_unit: fd.get('measurement_unit') || '', question_text: fd.get('question_text') || '', help_text: fd.get('help_text') || '', options_text: fd.get('options_text') || '' }; }
        function kraPayload() { var fd = new FormData(kraForm); return { kra_id: fd.get('kra_id') || 0, kra_name: fd.get('kra_name') || '', target_label: fd.get('target_label') || '', measurement_unit: fd.get('measurement_unit') || '', default_target_value: fd.get('default_target_value') || '', default_weight_pct: fd.get('default_weight_pct') || 0, audience: fd.get('audience') || 'employee', applicability: { employee_types: csv(fd.get('employee_types')) }, evidence_required: kraForm.elements.evidence_required.checked ? 1 : 0 }; }
        function setFormField(form, name, value) {
            if (!form || !form.elements) return;
            var field = form.elements[name];
            if (!field) return;
            field.value = value == null ? '' : value;
        }
        function updateTemplateDrawerSummary() {
            if (!templateForm || !templateDrawer) return;
            var name = String((templateForm.elements.template_name && templateForm.elements.template_name.value) || '').trim();
            var status = String((templateForm.elements.status && templateForm.elements.status.value) || 'draft');
            var rating = String((templateForm.elements.rating_scale_type && templateForm.elements.rating_scale_type.value) || 'rating_5');
            var profileSelect = templateForm.elements.weight_profile_key;
            var profileLabel = profileSelect && profileSelect.options && profileSelect.selectedIndex >= 0 ? profileSelect.options[profileSelect.selectedIndex].textContent : 'General Staff';
            var departments = getMultiValues(templateForm.elements.department_ids);
            var designations = getMultiValues(templateForm.elements.designation_ids);
            var total = 0;
            templateForm.querySelectorAll('[name^="section_weight_"]').forEach(function (input) { var value = parseFloat(input.value); if (!isNaN(value)) total += value; });
            total = Math.round(total * 100) / 100;
            var nameEl = templateDrawer.querySelector('[data-aft-template-summary-name]');
            var statusEl = templateDrawer.querySelector('[data-aft-template-summary-status]');
            var ratingEl = templateDrawer.querySelector('[data-aft-template-summary-rating]');
            var profileEl = templateDrawer.querySelector('[data-aft-template-summary-profile]');
            var deptEl = templateDrawer.querySelector('[data-aft-template-summary-departments]');
            var desigEl = templateDrawer.querySelector('[data-aft-template-summary-designations]');
            var weightEl = templateDrawer.querySelector('[data-aft-template-summary-weight]');
            var totalEl = templateDrawer.querySelector('[data-aft-template-weight-total]');
            var bar = templateDrawer.querySelector('[data-aft-template-weight-bar]');
            var note = templateDrawer.querySelector('[data-aft-template-weight-note]');
            var ready = templateDrawer.querySelector('[data-aft-template-summary-readiness]');
            if (nameEl) nameEl.textContent = name || 'Untitled template';
            if (statusEl) { statusEl.textContent = status.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); }); statusEl.className = 'erp-chip ' + (status === 'active' ? 'green' : (status === 'draft' ? 'orange' : 'blue')); }
            if (ratingEl) ratingEl.textContent = rating === 'rating_10' ? 'Rating 1–10' : 'Rating 1–5';
            if (profileEl) profileEl.textContent = String(profileLabel || 'General Staff').trim();
            if (deptEl) deptEl.textContent = departments.length ? (departments.length + ' selected') : 'All';
            if (desigEl) desigEl.textContent = designations.length ? (designations.length + ' selected') : 'All';
            if (weightEl) weightEl.textContent = total + '%';
            if (totalEl) totalEl.textContent = total + '%';
            if (bar) bar.style.width = Math.max(0, Math.min(100, total)) + '%';
            var totalOk = Math.abs(total - 100) < 0.01;
            if (note) note.textContent = totalOk ? 'Section plan totals 100%.' : ('Section plan currently totals ' + total + '%. Review this before activation.');
            if (ready) {
                var complete = !!name && totalOk;
                ready.classList.toggle('is-ready', complete);
                ready.innerHTML = '<i data-lucide="' + (complete ? 'check-circle-2' : 'circle-alert') + '"></i><div><strong>' + (complete ? 'Setup looks ready to save' : 'Draft setup needs review') + '</strong><p>' + (!name ? 'Enter a template name to continue.' : (!totalOk ? 'Review the section weight total before activation.' : 'Save this template, then add sections/questions and validate readiness.')) + '</p></div>';
            }
            refreshIcons();
        }
        function openTemplateDrawer(template) {
            if (!canManage) { showToast('You do not have permission to manage appraisal templates.', 'warning'); return; }
            if (!templateDrawer || !templateForm) { showToast('Template builder is unavailable. Reload Appraisal Setup and try again.', 'warning'); return; }
            try {
                template = template || null;
                templateForm.reset();
                renderSectionWeightGrid(template);
                var fields = templateForm.elements;
                if (fields.id) fields.id.value = template ? template.id || '' : '';
                if (fields.template_name) fields.template_name.value = template ? template.template_name || '' : '';
                if (fields.template_code) fields.template_code.value = template ? template.template_code || '' : '';
                if (fields.status) fields.status.value = template ? template.status || 'draft' : 'draft';
                if (fields.description) fields.description.value = template ? template.description || '' : '';
                if (fields.rating_scale_type) fields.rating_scale_type.value = template && template.rating_scale ? template.rating_scale.type || 'rating_5' : 'rating_5';
                if (fields.weight_profile_key) fields.weight_profile_key.value = template && template.default_weight ? template.default_weight.weight_profile_key || 'general_staff' : (state.enterpriseConfig.default_profile_key || 'general_staff');
                var applies = template && template.applies_to ? template.applies_to : {};
                if (fields.user_types) fields.user_types.value = listText(applies.user_types);
                if (fields.employee_types) fields.employee_types.value = listText(applies.employee_types || applies.employment_types);
                if (fields.employment_stages) fields.employment_stages.value = listText(applies.employment_stages);
                if (fields.job_levels) fields.job_levels.value = listText(applies.job_levels || applies.role_groups);
                if (fields.score_formula_note) fields.score_formula_note.value = template && template.default_weight ? template.default_weight.score_formula_note || '' : '';
                setMultiValue(fields.department_ids, applies.department_ids || []);
                setMultiValue(fields.designation_ids, applies.designation_ids || []);
                renderPickers();
                if (template && template.default_weight && template.default_weight.section_weights) Object.keys(template.default_weight.section_weights).forEach(function (key) { var el = fields['section_weight_' + key]; if (el) el.value = template.default_weight.section_weights[key]; });
                var title = templateDrawer.querySelector('[data-aft-template-title]') || page.querySelector('[data-aft-template-title]');
                if (title) title.textContent = template ? 'Edit Template' : 'New Template';
                updateTemplateDrawerSummary();
                openDrawer(templateDrawer);
            } catch (error) {
                console.error('[Appraisals] Failed to open template drawer.', error);
                showToast((error && error.message) ? error.message : 'Unable to open template builder.', 'error');
            }
        }
        function inferQuestionCategory(question, meta) {
            meta = meta || {};
            var explicit = String(meta.question_category || '').trim();
            if (explicit) return explicit;
            var type = String(question && question.question_type || '').toLowerCase();
            if (type === 'kra' || type === 'goal' || type === 'numeric') return 'kra';
            if (type === 'competency') return 'competency';
            if (type === 'behavior') return 'behavior';
            if (type === 'leadership') return 'leadership';
            if (type === 'attendance') return 'attendance';
            return 'general';
        }
        function openQuestionDrawer(question) {
            if (!canManage || !questionDrawer || !questionForm || !selectedTemplateId()) return;
            question = question || null;
            questionForm.reset();
            var meta = question && question.meta ? question.meta : {};
            var app = meta.applicability || {};
            questionForm.elements.template_question_id.value = question ? question.template_question_id || '' : '';
            questionForm.elements.section_name.value = question ? question.section_name || 'General' : 'General';
            questionForm.elements.section_type.value = question ? question.section_type || meta.section_type || 'general' : firstSectionType();
            questionForm.elements.question_category.value = inferQuestionCategory(question, meta);
            questionForm.elements.question_type.value = question ? question.question_type || 'text' : 'rating_5';
            questionForm.elements.audience.value = question ? question.audience || 'all' : 'all';
            questionForm.elements.weight_pct.value = question ? question.weight_pct || 0 : 0;
            questionForm.elements.sort_order.value = question ? question.sort_order || 0 : 0;
            questionForm.elements.is_required.checked = question ? parseInt(question.is_required || 0, 10) === 1 : true;
            questionForm.elements.evidence_required.checked = parseInt(meta.evidence_required || question && question.evidence_required || 0, 10) === 1;
            questionForm.elements.rating_anchor.value = meta.rating_anchor || '';
            questionForm.elements.question_bank_category.value = meta.question_bank_category || '';
            questionForm.elements.question_text.value = question ? question.question_text || '' : '';
            questionForm.elements.help_text.value = meta.help_text || '';
            questionForm.elements.response_mode.value = meta.response_mode || 'long';
            questionForm.elements.max_length.value = meta.max_length || 2000;
            questionForm.elements.yes_label.value = meta.yes_label || 'Yes';
            questionForm.elements.no_label.value = meta.no_label || 'No';
            questionForm.elements.dropdown_placeholder.value = meta.dropdown_placeholder || 'Select an option';
            questionForm.elements.target_label.value = meta.target_label || '';
            questionForm.elements.measurement_unit.value = meta.measurement_unit || '';
            questionForm.elements.target_value.value = meta.target_value || '';
            questionForm.elements.numeric_comparison.value = meta.numeric_comparison || 'higher_better';
            questionForm.elements.evidence_note_required.checked = parseInt(meta.evidence_note_required || 0, 10) === 1 || (!question && true);
            questionForm.elements.attendance_source.value = meta.attendance_source || 'system';
            questionForm.elements.attendance_explanation_required.checked = parseInt(meta.attendance_explanation_required || 0, 10) === 1;
            questionForm.elements.visibility_condition.value = meta.visibility_condition || '';
            questionForm.elements.q_employee_types.value = listText(app.employee_types);
            questionForm.elements.q_job_levels.value = listText(app.job_levels);
            questionForm.elements.options_text.value = question && question.options ? question.options.join('\n') : '';
            var title = page.querySelector('[data-aft-question-title]');
            if (title) title.textContent = question ? 'Edit Question' : 'New Question';
            syncQuestionBuilder();
            openDrawer(questionDrawer);
        }
        function firstSectionType() { var sections = state.enterpriseConfig.section_types || []; return sections.length ? sections[0].key : 'general'; }
        function listText(values) { return (values || []).join(', '); }
        function csv(value) { return String(value || '').split(',').map(function (v) { return v.trim(); }).filter(Boolean); }
        function setMultiValue(select, values) { if (!select) return; values = (values || []).map(function (v) { return String(v); }); Array.prototype.forEach.call(select.options || [], function (option) { option.selected = values.indexOf(String(option.value)) !== -1; }); }
        function openDrawer(drawer) {
            if (!drawer) return;
            drawer.__aftReturnFocus = document.activeElement;
            if (drawer.hasAttribute('data-aft-template-drawer') && drawer.parentElement !== document.body) {
                drawer.__aftHome = drawer.parentElement;
                document.body.appendChild(drawer);
                document.body.classList.add('aft-template-drawer-open');
            }
            drawer.hidden = false;
            requestAnimationFrame(function () {
                drawer.classList.add('open');
                refreshIcons();
                if (drawer.hasAttribute('data-aft-template-drawer')) {
                    updateTemplateDrawerSummary();
                    var focusTarget = drawer.querySelector('[name="template_name"]');
                    if (focusTarget) focusTarget.focus();
                }
            });
        }
        function closeDrawer(drawer) {
            if (!drawer) return;
            drawer.classList.remove('open');
            setTimeout(function () {
                drawer.hidden = true;
                if (drawer.hasAttribute('data-aft-template-drawer')) document.body.classList.remove('aft-template-drawer-open');
                if (drawer.__aftHome && drawer.parentElement === document.body) {
                    drawer.__aftHome.appendChild(drawer);
                    drawer.__aftHome = null;
                }
                var returnFocus = drawer.__aftReturnFocus;
                drawer.__aftReturnFocus = null;
                if (returnFocus && returnFocus.isConnected && typeof returnFocus.focus === 'function') returnFocus.focus();
            }, 220);
        }
        function formToTemplatePayload() { var fd = new FormData(templateForm); var sectionWeights = {}; var sectionPlan = []; (state.enterpriseConfig.section_types || []).forEach(function (row) { var key = row.key || ''; if (!key) return; var value = fd.get('section_weight_' + key) || row.default_weight || 0; sectionWeights[key] = value; sectionPlan.push({ key: key, label: row.label || key, weight: value, audience: 'all', required: 1, scoring_mode: row.scoring_mode || 'rating' }); }); return { id: fd.get('id') || 0, template_name: fd.get('template_name') || '', template_code: fd.get('template_code') || '', status: fd.get('status') || 'draft', description: fd.get('description') || '', rating_scale: { type: fd.get('rating_scale_type') || 'rating_5', anchor_source: 'settings' }, applies_to: { department_ids: getMultiValues(templateForm.elements.department_ids), designation_ids: getMultiValues(templateForm.elements.designation_ids), user_types: csv(fd.get('user_types')), employee_types: csv(fd.get('employee_types')), employment_types: csv(fd.get('employee_types')), employment_stages: csv(fd.get('employment_stages')), job_levels: csv(fd.get('job_levels')), role_groups: csv(fd.get('job_levels')) }, default_weight: { weight_profile_key: fd.get('weight_profile_key') || 'general_staff', section_weights: sectionWeights, section_plan: sectionPlan, self_review: 15, manager_review: sectionWeights.manager_feedback || 30, kra_target: sectionWeights.kra_goals || 35, attendance: sectionWeights.attendance || 10, behavior: sectionWeights.behavior || 10, hr_calibration: sectionWeights.hr_calibration || 10, score_formula_note: fd.get('score_formula_note') || '' } }; }
        function formToQuestionPayload() {
            var fd = new FormData(questionForm);
            return {
                template_id: selectedTemplateId(),
                template_question_id: fd.get('template_question_id') || 0,
                section_name: fd.get('section_name') || 'General',
                section_type: fd.get('section_type') || 'general',
                question_category: fd.get('question_category') || 'general',
                question_type: fd.get('question_type') || 'text',
                audience: fd.get('audience') || 'all',
                weight_pct: fd.get('weight_pct') || 0,
                sort_order: fd.get('sort_order') || 0,
                is_required: questionForm.elements.is_required.checked ? 1 : 0,
                evidence_required: questionForm.elements.evidence_required.checked ? 1 : 0,
                rating_anchor: fd.get('rating_anchor') || '',
                question_bank_category: fd.get('question_bank_category') || '',
                question_text: fd.get('question_text') || '',
                help_text: fd.get('help_text') || '',
                response_mode: fd.get('response_mode') || 'long',
                max_length: fd.get('max_length') || 2000,
                yes_label: fd.get('yes_label') || 'Yes',
                no_label: fd.get('no_label') || 'No',
                dropdown_placeholder: fd.get('dropdown_placeholder') || 'Select an option',
                target_label: fd.get('target_label') || '',
                measurement_unit: fd.get('measurement_unit') || '',
                target_value: fd.get('target_value') || '',
                numeric_comparison: fd.get('numeric_comparison') || 'higher_better',
                evidence_note_required: questionForm.elements.evidence_note_required && questionForm.elements.evidence_note_required.checked ? 1 : 0,
                attendance_source: fd.get('attendance_source') || 'system',
                attendance_explanation_required: questionForm.elements.attendance_explanation_required && questionForm.elements.attendance_explanation_required.checked ? 1 : 0,
                visibility_condition: fd.get('visibility_condition') || '',
                options_text: fd.get('options_text') || '',
                save_to_bank: questionForm.elements.save_to_bank && questionForm.elements.save_to_bank.checked ? 1 : 0,
                applicability: {
                    employee_types: csv(fd.get('q_employee_types')),
                    employment_types: csv(fd.get('q_employee_types')),
                    job_levels: csv(fd.get('q_job_levels'))
                }
            };
        }
        function getMultiValues(select) { if (!select) return []; return Array.prototype.filter.call(select.options || [], function (option) { return option.selected; }).map(function (option) { return option.value; }); }
        function findQuestion(id) { id = parseInt(id, 10) || 0; if (!state.selected || !state.selected.questions) return null; for (var i = 0; i < state.selected.questions.length; i++) if (parseInt(state.selected.questions[i].template_question_id, 10) === id) return state.selected.questions[i]; return null; }
        function questionTypeGroup(type) {
            type = String(type || 'text').toLowerCase();
            if (['rating_5','rating_10','competency','behavior','leadership','manager_only','hr_only'].indexOf(type) !== -1) return 'rating';
            if (type === 'yes_no') return 'yes_no';
            if (type === 'dropdown') return 'dropdown';
            if (['kra','goal','numeric'].indexOf(type) !== -1) return 'target';
            if (type === 'evidence') return 'evidence';
            if (type === 'attendance') return 'attendance';
            return 'text';
        }
        function syncQuestionBuilder() {
            if (!questionForm) return;
            var type = questionForm.elements.question_type.value || 'text';
            var group = questionTypeGroup(type);
            page.querySelectorAll('[data-aft-type-panel]').forEach(function (panel) {
                panel.classList.toggle('aft-hidden', panel.getAttribute('data-aft-type-panel') !== group);
            });
            if (group === 'evidence' && questionForm.elements.evidence_required) questionForm.elements.evidence_required.checked = true;
            renderQuestionLivePreview();
        }
        function previewChip(text, tone) { return '<span class="erp-chip ' + (tone || 'slate') + '">' + escapeHtml(text) + '</span>'; }
        function renderQuestionLivePreview() {
            var host = page.querySelector('[data-aft-question-preview]');
            if (!host || !questionForm) return;
            var fd = new FormData(questionForm);
            var type = String(fd.get('question_type') || 'text');
            var group = questionTypeGroup(type);
            var text = String(fd.get('question_text') || '').trim() || 'Your appraisal question will appear here.';
            var help = String(fd.get('help_text') || '').trim();
            var category = String(fd.get('question_category') || 'general').replace(/_/g, ' ');
            var audience = String(fd.get('audience') || 'all').replace(/_/g, ' ');
            var weight = parseFloat(fd.get('weight_pct') || 0) || 0;
            var required = !!(questionForm.elements.is_required && questionForm.elements.is_required.checked);
            var control = '';
            if (group === 'rating') {
                var max = type === 'rating_10' ? 10 : 5;
                var boxes = '';
                for (var i = 1; i <= max; i++) boxes += '<span>' + i + '</span>';
                control = '<div class="aft-qb-preview-control"><label>Rating</label><div class="aft-qb-preview-radio">' + boxes + '</div></div>';
            } else if (group === 'yes_no') {
                control = '<div class="aft-qb-preview-control"><label>Choose one</label><div class="aft-qb-preview-radio"><span>' + escapeHtml(fd.get('yes_label') || 'Yes') + '</span><span>' + escapeHtml(fd.get('no_label') || 'No') + '</span></div></div>';
            } else if (group === 'dropdown') {
                var choices = String(fd.get('options_text') || '').split(/\r?\n/).map(function (v) { return v.trim(); }).filter(Boolean);
                var opts = '<option>' + escapeHtml(fd.get('dropdown_placeholder') || 'Select an option') + '</option>' + choices.slice(0, 6).map(function (v) { return '<option>' + escapeHtml(v) + '</option>'; }).join('');
                control = '<div class="aft-qb-preview-control"><label>Selection</label><select class="aft-qb-preview-select" disabled>' + opts + '</select></div>';
            } else if (group === 'target') {
                var unit = String(fd.get('measurement_unit') || '').trim();
                var target = String(fd.get('target_value') || '').trim() || 'Not set';
                control = '<div class="aft-qb-preview-target"><div><span>' + escapeHtml(fd.get('target_label') || 'Target') + '</span><strong>' + escapeHtml(target + (unit ? ' ' + unit : '')) + '</strong></div><div><span>Actual</span><strong>Employee enters result</strong></div></div><input class="aft-qb-preview-input" disabled placeholder="Actual achievement">';
                if (type === 'kra' || type === 'goal') control += '<div class="aft-qb-preview-control"><label>Self rating / context</label><div class="aft-qb-preview-radio"><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span></div></div>';
            } else if (group === 'evidence') {
                control = '<div class="aft-qb-preview-control"><label>Evidence</label><input class="aft-qb-preview-input" disabled value="Choose file…"><textarea class="aft-qb-preview-textarea" disabled placeholder="Explain what this evidence demonstrates"></textarea></div>';
            } else if (group === 'attendance') {
                control = '<div class="aft-qb-preview-target"><div><span>Attendance source</span><strong>' + escapeHtml(fd.get('attendance_source') === 'manual_context' ? 'Manual context' : 'System attendance') + '</strong></div><div><span>Employee input</span><strong>Explanation / exception note</strong></div></div><textarea class="aft-qb-preview-textarea" disabled placeholder="Explain attendance exceptions"></textarea>';
            } else {
                var mode = String(fd.get('response_mode') || 'long');
                control = mode === 'short' ? '<input class="aft-qb-preview-input" disabled placeholder="Short answer">' : '<textarea class="aft-qb-preview-textarea" disabled placeholder="Write your answer"></textarea>';
            }
            host.innerHTML = '<article class="aft-qb-preview-card"><div class="aft-qb-preview-title"><strong>' + escapeHtml(text) + '</strong>' + (help ? '<span>' + escapeHtml(help) + '</span>' : '') + '</div><div class="aft-qb-preview-meta">' + previewChip(category, 'blue') + previewChip(audience, 'slate') + previewChip(required ? 'Required' : 'Optional', required ? 'orange' : 'slate') + (weight ? previewChip('Weight ' + weight + '%', 'violet') : previewChip('Informational', 'slate')) + '</div>' + control + '</article>';
            refreshIcons();
        }
        if (filterForm) filterForm.addEventListener('submit', function (event) { event.preventDefault(); var fd = new FormData(filterForm); state.filters.q = String(fd.get('q') || '').trim(); state.filters.status = String(fd.get('status') || 'all'); state.filters.question_type = String(fd.get('question_type') || 'all'); loadTemplates(); });
        page.addEventListener('click', function (event) {
            var tabBtn = event.target.closest('[data-aft-tab]');
            if (tabBtn) {
                state.activeTab = tabBtn.getAttribute('data-aft-tab') || 'structure';
                page.querySelectorAll('[data-aft-tab]').forEach(function (btn) {
                    btn.classList.toggle('active', btn.getAttribute('data-aft-tab') === state.activeTab);
                });
                page.querySelectorAll('[data-aft-tab-panel]').forEach(function (panel) {
                    var show = panel.getAttribute('data-aft-tab-panel') === state.activeTab;
                    if (show) panel.removeAttribute('hidden');
                    else panel.setAttribute('hidden', 'hidden');
                });
                return;
            }
            var templateBtn = event.target.closest('[data-aft-template-id]');
            if (templateBtn) { loadTemplates(parseInt(templateBtn.getAttribute('data-aft-template-id'), 10) || 0); return; }
            var cloneButton = event.target.closest('[data-aft-clone-template]');
            if (cloneButton) { var id=parseInt(cloneButton.getAttribute('data-aft-clone-template')||'0',10)||0; if(!id||!endpoints.cloneTemplate)return; postJson(endpoints.cloneTemplate,{template_id:id}).then(function(data){showToast('Template cloned.','success');loadTemplates(data.template&&data.template.id?data.template.id:0);}).catch(function(error){showToast(error.message||'Unable to clone template.','error');}); return; }
            if (event.target.closest('[data-aft-new-template]')) { page.__aftOpenNewTemplate(); return; }
            if (event.target.closest('[data-aft-edit-template]')) { openTemplateDrawer(state.selected); return; }
            if (event.target.closest('[data-aft-add-question]')) { openQuestionDrawer(null); return; }
            if (event.target.closest('[data-aft-new-section]')) { openSectionDrawer(); return; }
            if (event.target.closest('[data-aft-new-bank]')) { openBankDrawer(); return; }
            if (event.target.closest('[data-aft-new-kra]')) { openKraDrawer(); return; }
            if (event.target.closest('[data-aft-close-section]')) { closeDrawer(sectionDrawer); return; }
            if (event.target.closest('[data-aft-close-bank]')) { closeDrawer(bankDrawer); return; }
            if (event.target.closest('[data-aft-close-kra]')) { closeDrawer(kraDrawer); return; }
            var bankAdd = event.target.closest('[data-aft-bank-add]');
            if (bankAdd) { if (!selectedTemplateId()) { showToast('Select a template first.', 'warning'); return; } postJson(endpoints.addBankToTemplate, { template_id: selectedTemplateId(), bank_question_id: bankAdd.getAttribute('data-aft-bank-add') }).then(function (data) { state.selected = data.template || null; showToast('Question added to template.', 'success'); loadTemplates(selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to add bank question.', 'error'); }); return; }
            var kraAdd = event.target.closest('[data-aft-kra-add]');
            if (kraAdd) { if (!selectedTemplateId()) { showToast('Select a template first.', 'warning'); return; } postJson(endpoints.addKraToTemplate, { template_id: selectedTemplateId(), kra_id: kraAdd.getAttribute('data-aft-kra-add') }).then(function (data) { state.selected = data.template || null; showToast('KRA added to template.', 'success'); loadTemplates(selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to add KRA.', 'error'); }); return; }
            if (event.target.closest('[data-aft-reload]')) { loadTemplates(selectedTemplateId()); return; }
            if (event.target.closest('[data-aft-clear]')) { if (filterForm) filterForm.reset(); state.filters = { q: '', status: 'all', question_type: 'all' }; loadTemplates(); return; }
            if (event.target.closest('[data-aft-close-template]')) { closeDrawer(templateDrawer); return; }
            if (event.target.closest('[data-aft-close-question]')) { closeDrawer(questionDrawer); return; }
            var pickerAll = event.target.closest('[data-aft-picker-all]');
            if (pickerAll) { var allName = pickerAll.getAttribute('data-aft-picker-all'); var values = pickerOptions(allName).map(function (row) { return row.value; }); setPickerSelection(allName, values); return; }
            var pickerClear = event.target.closest('[data-aft-picker-clear]');
            if (pickerClear) { setPickerSelection(pickerClear.getAttribute('data-aft-picker-clear'), []); return; }
            var pickerRemove = event.target.closest('[data-aft-picker-remove]');
            if (pickerRemove) { setPickerValue(pickerRemove.getAttribute('data-aft-picker-remove'), pickerRemove.getAttribute('data-aft-picker-value'), false); return; }
            var editQuestion = event.target.closest('[data-aft-edit-question]');
            if (editQuestion) { openQuestionDrawer(findQuestion(editQuestion.getAttribute('data-aft-edit-question'))); return; }
            var deleteQuestion = event.target.closest('[data-aft-delete-question]');
            if (deleteQuestion) { var qid = parseInt(deleteQuestion.getAttribute('data-aft-delete-question'), 10) || 0; if (!qid || !window.confirm('Remove this question from the template?')) return; postJson(endpoints.deleteQuestion, { template_id: selectedTemplateId(), template_question_id: qid }).then(function () { showToast('Question removed.', 'success'); loadTemplates(selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to remove question.', 'error'); }); }
        });
        var saveTemplateBtn = page.querySelector('[data-aft-save-template]'); if (saveTemplateBtn) saveTemplateBtn.addEventListener('click', function () { if (!templateForm || !templateForm.reportValidity()) return; saveTemplateBtn.disabled = true; postJson(endpoints.saveTemplate, formToTemplatePayload()).then(function (data) { closeDrawer(templateDrawer); showToast('Template saved.', 'success'); loadTemplates(data.template && data.template.id ? data.template.id : selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to save template.', 'error'); }).finally(function () { saveTemplateBtn.disabled = false; }); });
        function validateQuestionBuilder() {
            if (!questionForm || !questionForm.reportValidity()) return false;
            var type = String(questionForm.elements.question_type.value || 'text');
            if (type === 'dropdown') {
                var choices = String(questionForm.elements.options_text.value || '').split(/\r?\n/).map(function (v) { return v.trim(); }).filter(Boolean);
                if (choices.length < 2) { showToast('Add at least two dropdown choices.', 'warning'); questionForm.elements.options_text.focus(); return false; }
            }
            var weight = parseFloat(questionForm.elements.weight_pct.value || 0);
            if (isNaN(weight) || weight < 0 || weight > 100) { showToast('Question weight must be between 0 and 100%.', 'warning'); return false; }
            return true;
        }
        var saveQuestionBtn = page.querySelector('[data-aft-save-question]'); if (saveQuestionBtn) saveQuestionBtn.addEventListener('click', function () { if (!validateQuestionBuilder()) return; saveQuestionBtn.disabled = true; postJson(endpoints.saveQuestion, formToQuestionPayload()).then(function (data) { closeDrawer(questionDrawer); state.selected = data.template || null; showToast('Question saved.', 'success'); loadTemplates(selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to save question.', 'error'); }).finally(function () { saveQuestionBtn.disabled = false; }); });
        var saveSectionBtn = page.querySelector('[data-aft-save-section]'); if (saveSectionBtn) saveSectionBtn.addEventListener('click', function () { if (!sectionForm || !sectionForm.reportValidity()) return; saveSectionBtn.disabled = true; postJson(endpoints.saveSection, sectionPayload()).then(function (data) { closeDrawer(sectionDrawer); state.selected = data.template || null; showToast('Section saved.', 'success'); loadTemplates(selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to save section.', 'error'); }).finally(function () { saveSectionBtn.disabled = false; }); });
        var saveBankBtn = page.querySelector('[data-aft-save-bank]'); if (saveBankBtn) saveBankBtn.addEventListener('click', function () { if (!bankForm || !bankForm.reportValidity()) return; saveBankBtn.disabled = true; postJson(endpoints.saveQuestionBank, bankPayload()).then(function () { closeDrawer(bankDrawer); showToast('Question bank item saved.', 'success'); loadTemplates(selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to save bank question.', 'error'); }).finally(function () { saveBankBtn.disabled = false; }); });
        var saveKraBtn = page.querySelector('[data-aft-save-kra]'); if (saveKraBtn) saveKraBtn.addEventListener('click', function () { if (!kraForm || !kraForm.reportValidity()) return; saveKraBtn.disabled = true; postJson(endpoints.saveKra, kraPayload()).then(function () { closeDrawer(kraDrawer); showToast('KRA / goal item saved.', 'success'); loadTemplates(selectedTemplateId()); }).catch(function (error) { showToast(error.message || 'Unable to save KRA.', 'error'); }).finally(function () { saveKraBtn.disabled = false; }); });
        function applyQuestionWorkspaceFilters() {
            var search = page.querySelector('[data-aft-question-search]');
            var audience = page.querySelector('[data-aft-question-audience]');
            var q = search ? String(search.value || '').toLowerCase().trim() : '';
            var a = audience ? String(audience.value || 'all') : 'all';
            var visible = 0;
            page.querySelectorAll('.aft-question-row[data-aft-question-id]').forEach(function (row) {
                var text = String(row.getAttribute('data-aft-question-search-text') || '').toLowerCase();
                var rowAudience = String(row.getAttribute('data-aft-question-audience-value') || 'all').toLowerCase();
                var audienceOk = a === 'all' || (a === 'all_roles' ? rowAudience === 'all' : rowAudience === a || rowAudience === 'all');
                var show = (!q || text.indexOf(q) !== -1) && audienceOk;
                row.classList.toggle('is-filtered', !show);
                if (show) visible++;
            });
            var count = page.querySelector('[data-aft-question-visible-count]');
            if (count) count.textContent = visible + ' shown';
        }
        page.addEventListener('input', function (event) {
            var search = event.target.closest('[data-aft-picker-search]');
            if (search) { renderPicker(search.getAttribute('data-aft-picker-search')); return; }
            if (event.target.closest('[data-aft-question-search]')) applyQuestionWorkspaceFilters();
        });
        page.addEventListener('change', function (event) {
            var choice = event.target.closest('[data-aft-picker-choice]');
            if (choice) { setPickerValue(choice.getAttribute('data-aft-picker-choice'), choice.value, choice.checked === true); return; }
            if (event.target.closest('[data-aft-question-audience]')) applyQuestionWorkspaceFilters();
        });
        if (templateDrawer) {
            templateDrawer.addEventListener('click', function (event) {
                if (event.target === templateDrawer) { closeDrawer(templateDrawer); return; }
                if (event.target.closest('[data-aft-close-template]')) { event.preventDefault(); closeDrawer(templateDrawer); return; }
                var pickerAll = event.target.closest('[data-aft-picker-all]');
                if (pickerAll) { event.preventDefault(); var allName = pickerAll.getAttribute('data-aft-picker-all'); setPickerSelection(allName, pickerOptions(allName).map(function (row) { return row.value; })); updateTemplateDrawerSummary(); return; }
                var pickerClear = event.target.closest('[data-aft-picker-clear]');
                if (pickerClear) { event.preventDefault(); setPickerSelection(pickerClear.getAttribute('data-aft-picker-clear'), []); updateTemplateDrawerSummary(); return; }
                var pickerRemove = event.target.closest('[data-aft-picker-remove]');
                if (pickerRemove) { event.preventDefault(); setPickerValue(pickerRemove.getAttribute('data-aft-picker-remove'), pickerRemove.getAttribute('data-aft-picker-value'), false); updateTemplateDrawerSummary(); return; }
            });
            templateDrawer.addEventListener('input', function (event) {
                var search = event.target.closest('[data-aft-picker-search]');
                if (search) { renderPicker(search.getAttribute('data-aft-picker-search')); return; }
                updateTemplateDrawerSummary();
            });
            templateDrawer.addEventListener('change', function (event) {
                var choice = event.target.closest('[data-aft-picker-choice]');
                if (choice) { setPickerValue(choice.getAttribute('data-aft-picker-choice'), choice.value, choice.checked === true); }
                updateTemplateDrawerSummary();
            });
            templateDrawer.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') { event.preventDefault(); closeDrawer(templateDrawer); }
            });
        }
        if (questionForm) { questionForm.addEventListener('input', syncQuestionBuilder); questionForm.addEventListener('change', syncQuestionBuilder); }
        page.__aftOpenNewTemplateImpl = function () { openTemplateDrawer(null); };
        page.__aftOpenNewTemplate = page.__aftOpenNewTemplateImpl;
        loadTemplates();
    })();
    </script>
</section>
<?php elseif ($active === 'cycles'): ?>
<?php
/**
 * HRMS Appraisals — Cycles page (master/detail workflow management).
 * PHP 7.4.33 compatible. Scoped under .appraisal-cycles-page.
 * Preserves data-ac-page / data-ac-can-manage / data-ac-endpoints contracts.
 */
if (!function_exists('esc')) {
    function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$baseUrl = rtrim(site_url(), '/');
$permissions = is_array($permissions ?? null) ? $permissions : array();
$canManage = in_array('*', $permissions, true) || in_array('appraisals.cycles.manage', $permissions, true);
$canForceClose = in_array('*', $permissions, true) || in_array('appraisals.cycles.force_close', $permissions, true);
$canReopenAfterCompleted = in_array('*', $permissions, true)
    || in_array('appraisals.assignments.reopen_after_completed_action', $permissions, true);

$endpoints = array(
    'data' => $baseUrl . '/hrms/admin/appraisals/cycles-data',
    'save' => $baseUrl . '/hrms/admin/appraisals/cycles/save',
    'wizardSave' => $baseUrl . '/hrms/admin/appraisals/cycles/wizard-save',
    'reviewerBatch' => $baseUrl . '/hrms/admin/appraisals/cycles/reviewers/batch-save',
    'configuration' => $baseUrl . '/hrms/admin/appraisals/configuration-data',
    'publish' => $baseUrl . '/hrms/admin/appraisals/cycles/publish',
    'close' => $baseUrl . '/hrms/admin/appraisals/cycles/close',
    'forceClose' => $baseUrl . '/hrms/admin/appraisals/cycles/force-close',
    'reopen' => $baseUrl . '/hrms/admin/appraisals/cycles/reopen',
    'cancel' => $baseUrl . '/hrms/admin/appraisals/cycles/cancel',
    'archive' => $baseUrl . '/hrms/admin/appraisals/cycles/archive',
    'assignmentReopen' => $baseUrl . '/hrms/admin/appraisals/assignments/reopen',
    'reviewerSave' => $baseUrl . '/hrms/admin/appraisals/cycles/reviewer/save',
);
?>
<section
    class="erp-page appraisal-cycles-page"
    data-ac-page
    data-ac-can-manage="<?= $canManage ? '1' : '0'; ?>"
    data-ac-can-force-close="<?= $canForceClose ? '1' : '0'; ?>"
    data-ac-can-reopen-after-completed="<?= $canReopenAfterCompleted ? '1' : '0'; ?>"
    data-ac-endpoints="<?= esc(json_encode($endpoints)); ?>"
>
<style>
.appraisal-cycles-page{--ac-panel-h:32rem;gap:1rem;overflow-x:clip}
.appraisal-cycles-page *{min-width:0;box-sizing:border-box}
.appraisal-cycles-page .ac-icon{width:2.25rem;height:2.25rem;border-radius:8px;display:grid;place-items:center;flex:0 0 auto}
.appraisal-cycles-page .ac-icon.blue{color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-cycles-page .ac-icon.green{color:var(--ems-green);background:var(--ems-green-soft)}
.appraisal-cycles-page .ac-icon.orange{color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-cycles-page .ac-icon.purple{color:var(--ems-purple);background:var(--ems-purple-soft)}
.appraisal-cycles-page .ac-icon.cyan{color:var(--ems-cyan);background:var(--ems-cyan-soft)}
.appraisal-cycles-page .ac-icon.slate{color:var(--ems-muted);background:var(--ems-surface-soft)}
.appraisal-cycles-page .ac-icon.red{color:var(--ems-red);background:var(--ems-red-soft)}
.appraisal-cycles-page .erp-page-hero{align-items:flex-start}
.appraisal-cycles-page .erp-page-hero-copy{display:flex;align-items:flex-start;gap:.875rem}
.appraisal-cycles-page .ac-hero-text{display:grid;gap:.3rem}
.appraisal-cycles-page .ac-kpi-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:.75rem}
.appraisal-cycles-page .ac-kpi-card{min-height:5.1rem;padding:.8rem .9rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid;grid-template-columns:1fr auto;gap:.35rem .65rem;align-items:start}
.appraisal-cycles-page .ac-kpi-card>div{display:grid;gap:.28rem}
.appraisal-cycles-page .ac-kpi-card span{color:var(--ems-muted);font-size:.675rem;font-weight:600;text-transform:uppercase;letter-spacing:.04em}
.appraisal-cycles-page .ac-kpi-card strong{color:var(--ems-text-deep);font-size:1.35rem;font-weight:600;line-height:1;letter-spacing:-.03em}
.appraisal-cycles-page .ac-kpi-card small{grid-column:1/-1;color:var(--ems-muted);font-size:.72rem;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.appraisal-cycles-page .ac-toolbar{display:grid;grid-template-columns:minmax(200px,1.4fr) minmax(140px,.7fr) minmax(140px,.7fr) auto auto;gap:.65rem;align-items:end}
.appraisal-cycles-page .ac-result-count{align-self:end;padding-bottom:.35rem;color:var(--ems-muted);font-size:.75rem;font-weight:600}
.appraisal-cycles-page .ac-workspace{display:grid;grid-template-columns:minmax(320px,.92fr) minmax(0,1.38fr);gap:.875rem;align-items:stretch}
.appraisal-cycles-page .ac-list-card,.appraisal-cycles-page .ac-preview-card{min-height:var(--ac-panel-h);display:flex;flex-direction:column}
.appraisal-cycles-page .ac-cycle-list,.appraisal-cycles-page .ac-preview-body{min-height:0;flex:1;overflow-y:auto;padding-right:.2rem}
.appraisal-cycles-page .ac-cycle-list{display:grid;gap:.55rem;align-content:start}
.appraisal-cycles-page .ac-cycle-item{width:100%;text-align:left;padding:.8rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-text-deep);display:grid;gap:.55rem;cursor:pointer;transition:border-color .15s ease,background .15s ease,box-shadow .15s ease}
.appraisal-cycles-page .ac-cycle-item:hover,.appraisal-cycles-page .ac-cycle-item.active{border-color:var(--ems-border-focus);background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-cycles-page .ac-cycle-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem}
.appraisal-cycles-page .ac-cycle-main{display:flex;align-items:flex-start;gap:.6rem;min-width:0}
.appraisal-cycles-page .ac-cycle-name{color:var(--ems-text-deep);font-size:.86rem;font-weight:600;line-height:1.3}
.appraisal-cycles-page .ac-cycle-meta{margin-top:.12rem;color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.4}
.appraisal-cycles-page .ac-cycle-foot{display:flex;flex-wrap:wrap;gap:.4rem;align-items:center}
.appraisal-cycles-page .ac-progress-mini{flex:1;min-width:7rem;width:100%;height:.45rem;border:0;border-radius:5px;overflow:hidden;appearance:none;background:var(--ems-surface);accent-color:var(--ems-primary)}
.appraisal-cycles-page .ac-progress-mini::-webkit-progress-bar{border:1px solid var(--ems-border-light);border-radius:5px;background:var(--ems-surface)}
.appraisal-cycles-page .ac-progress-mini::-webkit-progress-value{border-radius:5px;background:var(--ems-primary-gradient)}
.appraisal-cycles-page .ac-progress-mini::-moz-progress-bar{border-radius:5px;background:var(--ems-primary)}
.appraisal-cycles-page .ac-warn-dot{color:var(--ems-orange);font-size:.7rem;font-weight:600}
.appraisal-cycles-page .ac-preview-body{display:grid;gap:.85rem;align-content:start}
.appraisal-cycles-page .ac-preview-headline{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
.appraisal-cycles-page .ac-preview-title{display:flex;align-items:flex-start;gap:.7rem;min-width:0}
.appraisal-cycles-page .ac-section{padding:.8rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.65rem}
.appraisal-cycles-page .ac-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem}
.appraisal-cycles-page .ac-section-head h4{margin:0;color:var(--ems-text-deep);font-size:.84rem;font-weight:600}
.appraisal-cycles-page .ac-section-head p{margin:.18rem 0 0;color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.4}
.appraisal-cycles-page .ac-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
.appraisal-cycles-page .ac-detail-card{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:grid;gap:.2rem}
.appraisal-cycles-page .ac-detail-card span{color:var(--ems-muted);font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-cycles-page .ac-detail-card strong{color:var(--ems-text-deep);font-size:.8rem;font-weight:600;line-height:1.35}
.appraisal-cycles-page .ac-stage-rail{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.35rem}
.appraisal-cycles-page .ac-stage{padding:.45rem .35rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);text-align:center;display:grid;gap:.2rem}
.appraisal-cycles-page .ac-stage span{color:var(--ems-muted);font-size:.62rem;font-weight:600;line-height:1.25}
.appraisal-cycles-page .ac-stage strong{color:var(--ems-text-deep);font-size:.68rem;font-weight:600}
.appraisal-cycles-page .ac-stage.is-done{border-color:var(--ems-green);background:var(--ems-green-soft)}
.appraisal-cycles-page .ac-stage.is-current{border-color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-cycles-page .ac-stage.is-upcoming{opacity:.72}
.appraisal-cycles-page .ac-stage.is-blocked{border-color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-cycles-page .ac-meter-row{display:grid;gap:.35rem}
.appraisal-cycles-page .ac-meter-head{display:flex;justify-content:space-between;gap:.5rem;align-items:center}
.appraisal-cycles-page .ac-meter-head strong{font-size:.76rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-cycles-page .ac-meter-head span{font-size:.72rem;font-weight:600;color:var(--ems-muted)}
.appraisal-cycles-page .ac-meter{width:100%;height:.5rem;border:0;border-radius:5px;overflow:hidden;appearance:none;background:var(--ems-surface);accent-color:var(--ems-primary)}
.appraisal-cycles-page .ac-meter::-webkit-progress-bar{border:1px solid var(--ems-border-light);border-radius:5px;background:var(--ems-surface)}
.appraisal-cycles-page .ac-meter::-webkit-progress-value{border-radius:5px;background:var(--ems-primary-gradient)}
.appraisal-cycles-page .ac-meter::-moz-progress-bar{border-radius:5px;background:var(--ems-primary)}
.appraisal-cycles-page .ac-chip-row{display:flex;flex-wrap:wrap;gap:.35rem}
.appraisal-cycles-page .ac-action-row{display:flex;flex-wrap:wrap;gap:.45rem}
.appraisal-cycles-page .ac-action-row .erp-btn.danger,
.appraisal-cycles-page .ac-modal-foot .erp-btn.danger{color:var(--ems-red);border-color:var(--ems-red)}
.appraisal-cycles-page .ac-help{color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.45}
.appraisal-cycles-page .ac-scope-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
.appraisal-cycles-page .ac-scope-box{border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);padding:.7rem;display:grid;gap:.45rem}
.appraisal-cycles-page .ac-scope-box h4{margin:0;color:var(--ems-text-deep);font-size:.78rem;font-weight:600}
.appraisal-cycles-page .ac-scope-tools{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;justify-content:space-between}
.appraisal-cycles-page .ac-scope-tools .erp-input{min-height:1.9rem;font-size:.75rem}
.appraisal-cycles-page .ac-check-list{max-height:8.5rem;overflow-y:auto;display:grid;gap:.3rem;padding-right:.15rem}
.appraisal-cycles-page .ac-check{min-height:1.9rem;display:flex;align-items:center;gap:.45rem;padding:.3rem .45rem;border-radius:6px;color:var(--ems-text-deep);background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);font-size:.76rem;font-weight:500}
.appraisal-cycles-page .ac-check input{width:.9rem;height:.9rem;accent-color:var(--ems-blue)}
.appraisal-cycles-page .ac-check.is-hidden{display:none}
.appraisal-cycles-page .ac-drawer{width:min(780px,100vw)}
.appraisal-cycles-page .ac-form-section{padding:.85rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;gap:.7rem;margin-bottom:.7rem}
.appraisal-cycles-page .ac-form-section h4{margin:0;color:var(--ems-text-deep);font-size:.86rem;font-weight:600}
.appraisal-cycles-page .ac-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}
.appraisal-cycles-page .ac-reviewer-board{display:grid;gap:.55rem}
.appraisal-cycles-page .ac-reviewer-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(200px,.85fr) auto;gap:.55rem;align-items:center;padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
.appraisal-cycles-page .ac-reviewer-row.warning{border-color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-cycles-page .ac-reviewer-select{width:100%;min-height:2.1rem}
.appraisal-cycles-page .ac-reviewer-source{margin-top:.15rem;color:var(--ems-muted);font-size:.68rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em}
.appraisal-cycles-page .ac-reviewer-actions{display:flex;align-items:center;gap:.4rem;justify-content:flex-end;flex-wrap:wrap}
.appraisal-cycles-page .ac-reviewer-empty,.appraisal-cycles-page .ac-publish-note{padding:.7rem;border:1px dashed var(--ems-border-light);border-radius:6px;background:var(--ems-surface);color:var(--ems-muted);font-size:.74rem;font-weight:500;line-height:1.45}
.appraisal-cycles-page .ac-publish-note{border-style:solid}
.appraisal-cycles-page .ac-person-name{color:var(--ems-text-deep);font-size:.8rem;font-weight:600}
.appraisal-cycles-page .ac-person-meta{color:var(--ems-muted);font-size:.7rem;font-weight:500;margin-top:.1rem}
.appraisal-cycles-page .ac-preview-list{display:grid;gap:.45rem}
.appraisal-cycles-page .ac-preview-person{display:flex;align-items:center;justify-content:space-between;gap:.65rem;padding:.6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}
.appraisal-cycles-page .ac-modal-overlay{position:fixed;inset:0;z-index:80;background:color-mix(in srgb,var(--ems-text-deep) 35%,transparent);display:grid;place-items:center;padding:1rem}
.appraisal-cycles-page .ac-modal-overlay[hidden]{display:none!important}
.appraisal-cycles-page .ac-modal{width:min(480px,100%);border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card);display:grid}
.appraisal-cycles-page .ac-modal-head,.appraisal-cycles-page .ac-modal-foot{padding:.85rem 1rem;display:flex;align-items:flex-start;justify-content:space-between;gap:.65rem}
.appraisal-cycles-page .ac-modal-head{border-bottom:1px solid var(--ems-border-light)}
.appraisal-cycles-page .ac-modal-foot{border-top:1px solid var(--ems-border-light);justify-content:flex-end}
.appraisal-cycles-page .ac-modal-head h3{margin:0;font-size:.95rem;font-weight:600;color:var(--ems-text-deep)}
.appraisal-cycles-page .ac-modal-head p{margin:.2rem 0 0;color:var(--ems-muted);font-size:.74rem;font-weight:500;line-height:1.4}
.appraisal-cycles-page .ac-modal-body{padding:1rem;display:grid;gap:.7rem}
.appraisal-cycles-page .ac-modal-body .erp-field textarea{min-height:5rem;resize:vertical}
.appraisal-cycles-page .ac-modal-warn{padding:.65rem;border:1px solid var(--ems-orange);border-radius:6px;background:var(--ems-orange-soft);color:var(--ems-text-deep);font-size:.76rem;font-weight:500;line-height:1.45}
.appraisal-cycles-page .ac-busy{opacity:.65;pointer-events:none}
.appraisal-cycles-page.ac-busy .erp-drawer{pointer-events:none}
.appraisal-cycles-page .erp-drawer-overlay.ac-wizard-busy::after{content:"";position:absolute;inset:0;z-index:5;background:transparent;pointer-events:auto}

.appraisal-cycles-page .ac-scope-mode{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem}
.appraisal-cycles-page .ac-scope-mode-option{min-height:4.25rem;padding:.7rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);color:var(--ems-text);display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:.6rem;text-align:left;cursor:pointer;font:inherit}
.appraisal-cycles-page .ac-scope-mode-option:hover{border-color:var(--ems-border-control-hover);background:var(--ems-surface-soft)}
.appraisal-cycles-page .ac-scope-mode-option.is-active{border-color:var(--ems-blue);background:var(--ems-blue-soft)}
.appraisal-cycles-page .ac-scope-mode-option>svg{color:var(--ems-blue)}
.appraisal-cycles-page .ac-scope-mode-option span{display:grid;gap:.12rem}.appraisal-cycles-page .ac-scope-mode-option strong{font-size:.78rem;font-weight:600;color:var(--ems-text-deep)}.appraisal-cycles-page .ac-scope-mode-option small{font-size:.69rem;line-height:1.35;color:var(--ems-muted);font-weight:500}
.appraisal-cycles-page .ac-scope-mode-check{color:var(--ems-green)!important}.appraisal-cycles-page [data-ac-scope-target][hidden]{display:none!important}
.appraisal-cycles-page .ac-inline-status{display:flex;align-items:flex-start;gap:.5rem;padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);color:var(--ems-muted);font-size:.72rem;font-weight:500;line-height:1.45}.appraisal-cycles-page .ac-inline-status svg{margin-top:.05rem;color:var(--ems-blue)}
.appraisal-cycles-page .ac-scoring-preview{display:grid;gap:.5rem}.appraisal-cycles-page .ac-score-preview-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem}.appraisal-cycles-page .ac-score-preview-card{padding:.65rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);display:grid;gap:.18rem}.appraisal-cycles-page .ac-score-preview-card span{font-size:.68rem;color:var(--ems-muted);font-weight:600}.appraisal-cycles-page .ac-score-preview-card strong{font-size:.8rem;color:var(--ems-text-deep);font-weight:600}.appraisal-cycles-page .ac-score-preview-card.is-total{border-color:var(--ems-green)}.appraisal-cycles-page .ac-score-preview-card.is-warn{border-color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-cycles-page .ac-weight-list{display:flex;flex-wrap:wrap;gap:.35rem}
.appraisal-cycles-page .ac-reviewer-status-tabs{display:flex;gap:.35rem;flex-wrap:wrap;padding:.1rem 0}.appraisal-cycles-page .ac-reviewer-status-tab{min-height:2rem;padding:0 .6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface);color:var(--ems-muted);font:inherit;font-size:.7rem;font-weight:600;display:inline-flex;align-items:center;gap:.35rem;cursor:pointer}.appraisal-cycles-page .ac-reviewer-status-tab span{min-width:1.25rem;height:1.25rem;padding:0 .25rem;border-radius:5px;background:var(--ems-surface-soft);display:grid;place-items:center}.appraisal-cycles-page .ac-reviewer-status-tab.is-active{border-color:var(--ems-blue);background:var(--ems-blue-soft);color:var(--ems-primary)}
.appraisal-cycles-page .ac-reviewer-row.is-filtered{display:none!important}.appraisal-cycles-page .ac-reviewer-source strong{color:var(--ems-text-deep)}
.appraisal-cycles-page .ac-launch-readiness{display:grid;gap:.5rem;margin-top:.65rem}.appraisal-cycles-page .ac-launch-head{display:flex;justify-content:space-between;align-items:flex-start;gap:.65rem;padding:.7rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface)}.appraisal-cycles-page .ac-launch-head strong{display:block;font-size:.82rem;color:var(--ems-text-deep)}.appraisal-cycles-page .ac-launch-head p{margin:.18rem 0 0;font-size:.7rem;color:var(--ems-muted);line-height:1.4}.appraisal-cycles-page .ac-launch-list{display:grid;gap:.35rem}.appraisal-cycles-page .ac-launch-item{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:.5rem;align-items:center;padding:.55rem .6rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface)}.appraisal-cycles-page .ac-launch-item svg{width:15px;height:15px}.appraisal-cycles-page .ac-launch-item strong{font-size:.74rem;color:var(--ems-text-deep)}.appraisal-cycles-page .ac-launch-item span{font-size:.68rem;color:var(--ems-muted);font-weight:500}.appraisal-cycles-page .ac-launch-item.is-ok>svg{color:var(--ems-green)}.appraisal-cycles-page .ac-launch-item.is-warn>svg{color:var(--ems-orange)}
.appraisal-cycles-page .ac-cycle-health{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}.appraisal-cycles-page .ac-cycle-health-note{font-size:.67rem;font-weight:600;color:var(--ems-muted)}.appraisal-cycles-page .ac-cycle-health-note.warn{color:var(--ems-orange)}
.appraisal-cycles-page .ac-state-banner{display:flex;justify-content:space-between;gap:.75rem;align-items:flex-start;padding:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}.appraisal-cycles-page .ac-state-banner strong{display:block;font-size:.85rem;color:var(--ems-text-deep)}.appraisal-cycles-page .ac-state-banner p{margin:.18rem 0 0;font-size:.72rem;color:var(--ems-muted);line-height:1.45}.appraisal-cycles-page .ac-state-banner.is-draft{border-color:var(--ems-orange)}.appraisal-cycles-page .ac-state-banner.is-active{border-color:var(--ems-green)}
.appraisal-cycles-page .ac-disclosure{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden}.appraisal-cycles-page .ac-disclosure>summary{list-style:none;cursor:pointer;padding:.72rem .8rem;display:flex;align-items:center;justify-content:space-between;gap:.6rem;font-size:.78rem;font-weight:600;color:var(--ems-text-deep)}.appraisal-cycles-page .ac-disclosure>summary::-webkit-details-marker{display:none}.appraisal-cycles-page .ac-disclosure-body{padding:0 .75rem .75rem}
.appraisal-cycles-page .ac-more-actions{position:relative}.appraisal-cycles-page .ac-more-actions summary{list-style:none}.appraisal-cycles-page .ac-more-actions summary::-webkit-details-marker{display:none}.appraisal-cycles-page .ac-more-panel{margin-top:.45rem;display:flex;flex-wrap:wrap;gap:.45rem;padding:.55rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}
@media(max-width:1200px){.appraisal-cycles-page .ac-kpi-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.appraisal-cycles-page .ac-stage-rail{grid-template-columns:repeat(4,minmax(0,1fr))}}
@media(max-width:1024px){.appraisal-cycles-page .ac-workspace{grid-template-columns:1fr}.appraisal-cycles-page .ac-toolbar{grid-template-columns:minmax(0,1fr) minmax(0,.8fr) minmax(0,.8fr) auto auto}}
@media(max-width:900px){.appraisal-cycles-page .ac-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.appraisal-cycles-page .ac-stage-rail{grid-template-columns:repeat(3,minmax(0,1fr))}.appraisal-cycles-page .ac-reviewer-row{grid-template-columns:1fr}}
@media(max-width:768px){.appraisal-cycles-page .ac-toolbar,.appraisal-cycles-page .ac-detail-grid,.appraisal-cycles-page .ac-form-grid,.appraisal-cycles-page .ac-scope-grid,.appraisal-cycles-page .ac-scope-mode,.appraisal-cycles-page .ac-score-preview-grid{grid-template-columns:1fr}.appraisal-cycles-page .ac-drawer{width:100vw}.appraisal-cycles-page .ac-stage-rail{grid-template-columns:repeat(2,minmax(0,1fr))}}
.appraisal-cycles-page .ac-wizard-head{display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-bottom:.8rem;padding:.65rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}
.appraisal-cycles-page .ac-wizard-steps{display:flex;gap:.35rem;flex-wrap:wrap}
.appraisal-cycles-page .ac-wizard-step{min-height:2.25rem;padding:0 .65rem;border:1px solid transparent;border-radius:6px;background:transparent;color:var(--ems-muted);font:inherit;font-size:.72rem;font-weight:600;display:inline-flex;align-items:center;gap:.35rem;cursor:pointer}
.appraisal-cycles-page .ac-wizard-step span{width:1.35rem;height:1.35rem;border-radius:5px;display:grid;place-items:center;background:var(--ems-surface);border:1px solid var(--ems-border-light)}
.appraisal-cycles-page .ac-wizard-step.is-active{color:var(--ems-primary);background:var(--ems-blue-soft);border-color:var(--ems-border-focus)}
.appraisal-cycles-page .ac-wizard-step.is-done{color:var(--ems-green)}
.appraisal-cycles-page [data-ac-wizard-panel][hidden]{display:none!important}
.appraisal-cycles-page .ac-wizard-divider{height:1px;background:var(--ems-border-light);margin:.3rem 0}
.appraisal-cycles-page .ac-wizard-summary{margin-top:.75rem;padding:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem}
.appraisal-cycles-page .ac-wizard-summary .ac-detail-card{background:var(--ems-surface)}
@media(max-width:760px){.appraisal-cycles-page .ac-wizard-head{align-items:flex-start;flex-direction:column}.appraisal-cycles-page .ac-wizard-steps{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));width:100%}.appraisal-cycles-page .ac-wizard-summary{grid-template-columns:1fr}}

@media(max-width:640px){.appraisal-cycles-page .ac-kpi-grid{grid-template-columns:1fr}.appraisal-cycles-page{--ac-panel-h:22rem}.appraisal-cycles-page .ac-action-row .erp-btn{flex:1 1 calc(50% - .45rem)}}
</style>

<header class="erp-page-hero">
    <div class="erp-page-hero-copy">
        <span class="ac-icon purple"><i data-lucide="calendar-range"></i></span>
        <div class="ac-hero-text">
            <span class="erp-page-eyebrow">Appraisal workflow</span>
            <h2 class="erp-page-title">Appraisal Cycles</h2>
            <p class="erp-page-desc">Create cycles, set review windows, assign reviewers, publish assignments, and close completed workflows.</p>
        </div>
    </div>
    <div class="erp-page-actions">
        <button type="button" class="erp-btn" data-ac-reload><i data-lucide="refresh-cw"></i> Reload</button>
        <?php if ($canManage): ?>
        <button type="button" class="erp-btn primary" data-ac-new><i data-lucide="plus"></i> Create Cycle</button>
        <?php endif; ?>
    </div>
</header>

<section class="ac-kpi-grid" data-ac-kpis>
    <article class="ac-kpi-card"><div><span>Loading</span><strong>—</strong></div><span class="ac-icon blue"><i data-lucide="loader-circle"></i></span><small>Fetching cycle summary…</small></article>
</section>

<form class="erp-toolbar ac-toolbar" data-ac-filter-form>
    <div class="erp-field">
        <label>Search</label>
        <input class="erp-input" type="search" name="q" placeholder="Cycle name or code…" autocomplete="off">
    </div>
    <div class="erp-field">
        <label>Status</label>
        <select class="erp-select" name="status">
            <option value="all">All statuses</option>
            <option value="draft">Draft</option>
            <option value="published">Published / Active</option>
            <option value="results_published">Results published</option>
            <option value="closed">Closed</option>
            <option value="archived">Archived</option>
            <option value="cancelled">Cancelled</option>
            <optgroup label="Legacy stored values (historical)">
                <option value="self_review_open">Self review open (legacy)</option>
                <option value="manager_review_open">Manager review open (legacy)</option>
                <option value="calibration">Calibration (legacy)</option>
                <option value="finalized">Finalized (legacy cycle)</option>
            </optgroup>
        </select>
    </div>
    <div class="erp-field">
        <label>Cycle type</label>
        <select class="erp-select" name="cycle_type">
            <option value="all">All types</option>
            <option value="monthly">Monthly</option>
            <option value="quarterly">Quarterly</option>
            <option value="half_yearly">Half-yearly</option>
            <option value="yearly">Yearly</option>
            <option value="custom">Custom</option>
        </select>
    </div>
    <button type="button" class="erp-btn" data-ac-clear><i data-lucide="x"></i> Clear</button>
    <div class="ac-result-count" data-ac-count>0 shown</div>
</form>

<section class="ac-workspace">
    <article class="erp-card ac-list-card">
        <div class="erp-card-head">
            <div>
                <h3 class="erp-card-title"><i data-lucide="list-checks"></i> Cycles</h3>
                <p class="erp-card-note">Select a cycle to manage workflow and reviewers.</p>
            </div>
        </div>
        <div class="ac-cycle-list" data-ac-list><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading cycles']); ?></div>
    </article>
    <article class="erp-card ac-preview-card">
        <div class="erp-card-head">
            <div>
                <h3 class="erp-card-title"><i data-lucide="panel-right"></i> Selected cycle</h3>
                <p class="erp-card-note">Dates, scope, completion, reviewers, and lifecycle actions.</p>
            </div>
            <span class="erp-chip slate" data-ac-preview-chip>No selection</span>
        </div>
        <div class="ac-preview-body" data-ac-preview><div class="erp-empty">Select a cycle from the list to open its detail.</div></div>
    </article>
</section>

<div class="erp-drawer-overlay" data-ac-drawer hidden>
    <aside class="erp-drawer ac-drawer">
        <div class="erp-drawer-head">
            <div>
                <h3 data-ac-drawer-title>Create Cycle</h3>
                <p class="erp-card-note">Set who participates, how they are scored, who reviews them, and when the cycle launches.</p>
            </div>
            <button type="button" class="erp-icon-btn" data-ac-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="erp-drawer-body">
            <form data-ac-form>
                <input type="hidden" name="id" value="0">
                <div class="ac-wizard-head">
                    <div class="ac-wizard-steps" aria-label="Cycle creation steps">
                        <button type="button" class="ac-wizard-step is-active" data-ac-wizard-jump="1"><span>1</span> Basics &amp; Employees</button>
                        <button type="button" class="ac-wizard-step" data-ac-wizard-jump="2"><span>2</span> Form &amp; Scoring</button>
                        <button type="button" class="ac-wizard-step" data-ac-wizard-jump="3"><span>3</span> Reviewers</button>
                        <button type="button" class="ac-wizard-step" data-ac-wizard-jump="4"><span>4</span> Schedule &amp; Launch</button>
                    </div>
                    <span class="erp-chip blue" data-ac-wizard-count>Step 1 of 4</span>
                </div>

                <section class="ac-form-section" data-ac-wizard-panel="1">
                    <h4>Basics</h4>
                    <div class="ac-form-grid">
                        <div class="erp-field"><label>Cycle name</label><input class="erp-input" name="cycle_name" required placeholder="Annual Review 2026"></div>
                        <div class="erp-field"><label>Cycle code</label><input class="erp-input" name="cycle_code" placeholder="Auto-generated if blank"></div>
                        <div class="erp-field"><label>Cycle type</label><select class="erp-select" name="cycle_type"><option value="yearly">Yearly</option><option value="half_yearly">Half-yearly</option><option value="quarterly">Quarterly</option><option value="monthly">Monthly</option><option value="custom">Custom</option></select></div>
                        <div class="erp-field"><label>Review period start</label><input class="erp-input" type="date" name="review_period_start" required></div>
                        <div class="erp-field"><label>Review period end</label><input class="erp-input" type="date" name="review_period_end" required></div>
                    </div>
                    <div class="ac-wizard-divider"></div>
                    <div class="ac-section-head"><div><h4>Employees in this cycle</h4><p class="ac-help">Choose the population explicitly. The final employee scope is frozen when the cycle is published.</p></div></div>
                    <div class="ac-scope-mode" role="group" aria-label="Employee scope mode">
                        <button type="button" class="ac-scope-mode-option is-active" data-ac-scope-mode="all"><i data-lucide="users-round"></i><span><strong>All eligible employees</strong><small>Use the appraisal eligibility rules for the whole organization.</small></span><i data-lucide="check-circle-2" class="ac-scope-mode-check"></i></button>
                        <button type="button" class="ac-scope-mode-option" data-ac-scope-mode="selected"><i data-lucide="list-filter"></i><span><strong>Selected organizational scope</strong><small>Limit by branch, department, designation, or employee type.</small></span><i data-lucide="circle" class="ac-scope-mode-check"></i></button>
                    </div>
                    <div data-ac-scope-target hidden>
                        <div class="ac-chip-row" data-ac-scope-counts></div>
                        <div class="ac-scope-grid" data-ac-scope></div>
                    </div>
                    <div class="ac-inline-status" data-ac-eligibility-preview><i data-lucide="info"></i><span>Eligible employee count will be calculated when this draft is prepared for reviewer mapping.</span></div>
                </section>

                <section class="ac-form-section" data-ac-wizard-panel="2" hidden>
                    <h4>Template and scoring policy</h4>
                    <div class="ac-form-grid">
                        <div class="erp-field"><label>Appraisal template</label><select class="erp-select" name="template_id" data-ac-template-select required><option value="0">Select active template</option></select></div>
                        <div class="erp-field"><label>Rating scale version</label><select class="erp-select" name="rating_scale_id" data-ac-rating-scale><option value="0">Current workflow scale</option></select></div>
                        <div class="erp-field"><label>Weight profile version</label><select class="erp-select" name="weight_profile_id" data-ac-weight-profile><option value="0">Current workflow weights</option></select></div>
                        <div class="erp-field"><label>Attendance weight %</label><input class="erp-input" type="number" min="0" max="100" step="0.01" name="attendance_weight_pct" value="10"></div>
                    </div>
                    <div class="ac-scoring-preview" data-ac-scoring-preview><div class="ac-inline-status"><i data-lucide="calculator"></i><span>Select a weight profile to preview the effective scoring mix.</span></div></div>
                    <div class="ac-publish-note"><strong>Frozen on launch.</strong> Template, rating scale, weight profile, grade policy and attendance treatment are snapshotted when the cycle is published. Later settings changes will not rewrite this cycle.</div>
                </section>

                <section class="ac-form-section" data-ac-wizard-panel="3" hidden>
                    <div class="ac-section-head"><div><h4>Manual reviewer assignment</h4><p class="ac-help">Suggestions may prefill reviewers, but HR must explicitly confirm every eligible employee before the cycle can be published.</p></div><span class="erp-chip orange" data-ac-wizard-reviewer-count>0 mapped</span></div>
                    <div class="ac-reviewer-status-tabs" aria-label="Reviewer mapping status">
                        <button type="button" class="ac-reviewer-status-tab is-active" data-ac-reviewer-status="all">All <span data-ac-reviewer-status-count="all">0</span></button>
                        <button type="button" class="ac-reviewer-status-tab" data-ac-reviewer-status="ready">Mapped <span data-ac-reviewer-status-count="ready">0</span></button>
                        <button type="button" class="ac-reviewer-status-tab" data-ac-reviewer-status="missing">Unmapped <span data-ac-reviewer-status-count="missing">0</span></button>
                        <button type="button" class="ac-reviewer-status-tab" data-ac-reviewer-status="override">Overrides <span data-ac-reviewer-status-count="override">0</span></button>
                        <button type="button" class="ac-reviewer-status-tab" data-ac-reviewer-status="conflict">Invalid <span data-ac-reviewer-status-count="conflict">0</span></button>
                    </div>
                    <div class="ac-reviewer-toolbar" data-ac-reviewer-toolbar>
                        <label class="ac-reviewer-search"><i data-lucide="search"></i><input class="erp-input" type="search" placeholder="Search employee, code, department…" data-ac-reviewer-search></label>
                        <select class="erp-select" data-ac-reviewer-department><option value="all">All departments</option></select>
                        <select class="erp-select" data-ac-reviewer-bulk><option value="0">Choose reviewer for visible employees</option></select>
                        <button type="button" class="erp-btn" data-ac-reviewer-apply><i data-lucide="user-round-check"></i> Apply to Visible</button>
                    </div>
                    <div class="ac-reviewer-board" data-ac-wizard-reviewers><div class="ac-reviewer-empty">Complete Basics and Template, then continue to prepare the eligible employee list.</div></div>
                </section>

                <section class="ac-form-section" data-ac-wizard-panel="4" hidden>
                    <div class="ac-section-head"><div><h4>Schedule &amp; launch review</h4><p class="ac-help">Set the employee, manager, calibration and target publication windows. Approval stages continue according to Rules &amp; Settings.</p></div></div>
                    <div class="ac-form-grid">
                        <div class="erp-field"><label>Self-review start</label><input class="erp-input" type="date" name="self_review_start"></div>
                        <div class="erp-field"><label>Self-review due</label><input class="erp-input" type="date" name="self_review_due"></div>
                        <div class="erp-field"><label>Manager-review start</label><input class="erp-input" type="date" name="manager_review_start"></div>
                        <div class="erp-field"><label>Manager-review due</label><input class="erp-input" type="date" name="manager_review_due"></div>
                        <div class="erp-field"><label>Calibration due</label><input class="erp-input" type="date" name="calibration_due"></div>
                        <div class="erp-field"><label>Result publish date</label><input class="erp-input" type="date" name="result_publish_date"></div>
                    </div>
                    <div class="ac-launch-readiness" data-ac-launch-readiness></div>
                    <div class="ac-wizard-summary" data-ac-wizard-summary></div>
                </section>
            </form>
        </div>
        <div class="erp-drawer-foot">
            <button type="button" class="erp-btn" data-ac-close>Cancel</button>
            <button type="button" class="erp-btn" data-ac-wizard-back hidden><i data-lucide="arrow-left"></i> Back</button>
            <button type="button" class="erp-btn primary" data-ac-wizard-next>Next <i data-lucide="arrow-right"></i></button>
            <button type="button" class="erp-btn primary" data-ac-save hidden><i data-lucide="save"></i> Save Cycle Setup</button>
        </div>
    </aside>
</div>

<div class="ac-modal-overlay" data-ac-modal hidden>
    <div class="ac-modal" role="dialog" aria-modal="true">
        <div class="ac-modal-head">
            <div>
                <h3 data-ac-modal-title>Confirm</h3>
                <p data-ac-modal-subtitle></p>
            </div>
            <button type="button" class="erp-icon-btn" data-ac-modal-cancel aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="ac-modal-body" data-ac-modal-body></div>
        <div class="ac-modal-foot">
            <button type="button" class="erp-btn" data-ac-modal-cancel>Cancel</button>
            <button type="button" class="erp-btn primary" data-ac-modal-confirm>Confirm</button>
        </div>
    </div>
</div>

<div class="erp-toast" data-ac-toast></div>

<script>
(function () {
    var page = document.querySelector('[data-ac-page]');
    if (!page || page.dataset.ready === '1') return;
    page.dataset.ready = '1';

    var canManage = page.getAttribute('data-ac-can-manage') === '1';
    var initialCycleId = parseInt(new URLSearchParams(window.location.search || '').get('cycle_id') || '0', 10) || 0;
    var canForceClose = page.getAttribute('data-ac-can-force-close') === '1';
    var canReopenAfterCompleted = page.getAttribute('data-ac-can-reopen-after-completed') === '1';
    var ep = {};
    try { ep = JSON.parse(page.getAttribute('data-ac-endpoints') || '{}'); } catch (e) { ep = {}; }

    var state = {
        cycles: [],
        selected: null,
        lookups: {},
        templates: [],
        reviewerCandidates: [],
        configuration: {rating_scales:[],weight_profiles:[]},
        wizardStep: 1,
        scopeMode: 'all',
        reviewerStatusFilter: 'all',
        summary: {},
        filters: { q: '', status: 'all', cycle_type: 'all' },
        loading: false,
        busy: false,
        modal: null,
        wizardTraceSeq: 0,
        wizardRenderCount: 0,
        wizardStepCallCount: 0,
        _reviewerRenderGeneration: 0
    };

    function wizardTrace(tag, extra) {
        try {
            state.wizardTraceSeq += 1;
            var panel = page.querySelector('[data-ac-wizard-panel]:not([hidden])');
            var activeJump = page.querySelector('[data-ac-wizard-jump].is-active');
            var payload = {
                t: state.wizardTraceSeq,
                tag: tag,
                wizardStep: state.wizardStep,
                busy: !!state.busy,
                ariaBusy: page.getAttribute('aria-busy'),
                visiblePanel: panel ? panel.getAttribute('data-ac-wizard-panel') : null,
                badge: els.wizardCount ? String(els.wizardCount.textContent || '') : null,
                activeJump: activeJump ? activeJump.getAttribute('data-ac-wizard-jump') : null,
                renderCount: state.wizardRenderCount,
                setStepCount: state.wizardStepCallCount
            };
            if (extra && typeof extra === 'object') {
                Object.keys(extra).forEach(function (k) { payload[k] = extra[k]; });
            }
            console.info('[appraisal-wizard][transition]', payload);
        } catch (ignore) {}
    }

    var $ = function (s) { return page.querySelector(s); };
    var els = {
        kpis: $('[data-ac-kpis]'),
        list: $('[data-ac-list]'),
        count: $('[data-ac-count]'),
        preview: $('[data-ac-preview]'),
        previewChip: $('[data-ac-preview-chip]'),
        form: $('[data-ac-form]'),
        drawer: $('[data-ac-drawer]'),
        title: $('[data-ac-drawer-title]'),
        scope: $('[data-ac-scope]'),
        scopeCounts: $('[data-ac-scope-counts]'),
        template: $('[data-ac-template-select]'),
        toast: $('[data-ac-toast]'),
        modal: $('[data-ac-modal]'),
        modalTitle: $('[data-ac-modal-title]'),
        modalSub: $('[data-ac-modal-subtitle]'),
        modalBody: $('[data-ac-modal-body]'),
        modalConfirm: $('[data-ac-modal-confirm]'),
        wizardBack: $('[data-ac-wizard-back]'),
        wizardNext: $('[data-ac-wizard-next]'),
        wizardSave: $('[data-ac-save]'),
        wizardCount: $('[data-ac-wizard-count]'),
        wizardReviewers: $('[data-ac-wizard-reviewers]'),
        wizardReviewerCount: $('[data-ac-wizard-reviewer-count]'),
        wizardSummary: $('[data-ac-wizard-summary]'),
        ratingScale: $('[data-ac-rating-scale]'),
        weightProfile: $('[data-ac-weight-profile]'),
        scopeTarget: $('[data-ac-scope-target]'),
        eligibilityPreview: $('[data-ac-eligibility-preview]'),
        scoringPreview: $('[data-ac-scoring-preview]'),
        launchReadiness: $('[data-ac-launch-readiness]')
    };

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c];
        });
    }
    function n(v) { v = parseInt(v || 0, 10); return isNaN(v) ? 0 : v; }
    function pct(part, total) {
        total = n(total); part = n(part);
        if (total <= 0) return 0;
        return Math.max(0, Math.min(100, Math.round((part / total) * 100)));
    }
    function chip(t, c) {
        c = c || 'slate';
        if (c === 'green') c = 'emerald';
        return '<span class="erp-chip ' + esc(c) + '">' + esc(t) + '</span>';
    }
    function toast(m, err) {
        els.toast.textContent = m;
        els.toast.classList.toggle('error', !!err);
        els.toast.classList.add('show');
        clearTimeout(els.toast.timer);
        els.toast.timer = setTimeout(function () { els.toast.classList.remove('show'); }, 3600);
    }
    function icons() { if (window.lucide) window.lucide.createIcons(); }
    function setBusy(on) {
        state.busy = !!on;
        page.classList.toggle('ac-busy', state.busy);
        page.setAttribute('aria-busy', state.busy ? 'true' : 'false');
        if (els.drawer) els.drawer.classList.toggle('ac-wizard-busy', state.busy);
        if (els.modalConfirm) els.modalConfirm.disabled = !!on;
        if (els.wizardNext) els.wizardNext.disabled = !!on;
        if (els.wizardBack) els.wizardBack.disabled = !!on;
        wizardTrace(on ? 'setBusy(true)' : 'setBusy(false)');
    }
    function req(url, opt) {
        opt = opt || {};
        opt.credentials = 'same-origin';
        opt.headers = Object.assign({
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }, opt.headers || {});
        return fetch(url, opt).then(function (r) {
            return r.text().then(function (t) {
                var j = {};
                try { j = t ? JSON.parse(t) : {}; } catch (e) { j = {}; }
                if (!r.ok || j.success === false) throw new Error(j.message || ('Request failed ' + r.status));
                return j.data || j;
            });
        });
    }
    function tone(st) {
        if (st === 'draft') return 'orange';
        if (st === 'published' || st === 'self_review_open' || st === 'manager_review_open') return 'green';
        if (st === 'calibration' || st === 'finalized' || st === 'results_published') return 'purple';
        if (st === 'closed' || st === 'cancelled' || st === 'archived') return 'slate';
        return 'blue';
    }
    function reviewerTone(st) {
        if (st === 'ready') return 'green';
        if (st === 'manual_override') return 'purple';
        if (st === 'missing_reviewer' || st === 'self_reviewer' || st === 'inactive_reviewer') return 'orange';
        return 'slate';
    }

    var STAGE_ORDER = [
        { key: 'draft', label: 'Draft' },
        { key: 'published', label: 'Published / Active' },
        { key: 'results_published', label: 'Results published' },
        { key: 'closed', label: 'Closed' }
    ];
    function stageIndex(status) {
        var map = {
            draft: 0,
            published: 1,
            self_review_open: 1,
            manager_review_open: 1,
            calibration: 1,
            finalized: 1,
            results_published: 2,
            closed: 3,
            archived: 3,
            cancelled: -1
        };
        return map[status] != null ? map[status] : 0;
    }
    function renderStages(c) {
        var st = String(c.status || 'draft');
        var idx = stageIndex(st);
        var blocked = n((c.assignment_health || {}).missing_reviewer_total) > 0 && idx >= 1 && idx < 3;
        if (st === 'cancelled') {
            return '<div class="ac-help">This cycle is cancelled. Archive when ready for history.</div>';
        }
        return '<div class="ac-stage-rail">' + STAGE_ORDER.map(function (s, i) {
            var cls = 'ac-stage';
            if (idx < 0) cls += ' is-upcoming';
            else if (i < idx) cls += ' is-done';
            else if (i === idx) cls += blocked ? ' is-blocked' : ' is-current';
            else cls += ' is-upcoming';
            var mark = i < idx ? 'Done' : (i === idx ? (blocked ? 'Attention' : 'Current') : 'Next');
            return '<div class="' + cls + '"><span>' + esc(s.label) + '</span><strong>' + esc(mark) + '</strong></div>';
        }).join('') + '</div>';
    }

    function hasSelectedScope() {
        return page.querySelectorAll('[data-scope-key]:checked').length > 0;
    }
    function setScopeMode(mode) {
        state.scopeMode = mode === 'selected' ? 'selected' : 'all';
        page.querySelectorAll('[data-ac-scope-mode]').forEach(function (button) {
            var active = button.getAttribute('data-ac-scope-mode') === state.scopeMode;
            button.classList.toggle('is-active', active);
            var icon = button.querySelector('.ac-scope-mode-check');
            if (icon) icon.setAttribute('data-lucide', active ? 'check-circle-2' : 'circle');
        });
        if (els.scopeTarget) els.scopeTarget.hidden = state.scopeMode !== 'selected';
        if (state.scopeMode === 'all') {
            page.querySelectorAll('[data-scope-key]').forEach(function (input) { input.checked = false; });
        }
        updateScopeCounts();
        renderEligibilityPreview();
        icons();
    }
    function renderEligibilityPreview() {
        if (!els.eligibilityPreview) return;
        var formId = els.form && els.form.elements.id ? parseInt(els.form.elements.id.value || '0', 10) || 0 : 0;
        var selected = state.selected && formId > 0 && String(state.selected.id || '') === String(formId) ? state.selected : {};
        var reviewerRows = selected.reviewer_preview || [];
        var health = selected.assignment_health || {};
        var eligible = n((selected.reviewer_summary || {}).eligible_total || health.eligible_total || reviewerRows.length);
        var scopeText = state.scopeMode === 'all' ? 'all employees allowed by appraisal eligibility rules' : 'the selected organizational scope';
        if (eligible > 0) {
            els.eligibilityPreview.innerHTML = '<i data-lucide="users-round"></i><span><strong>' + esc(eligible) + ' eligible employee' + (eligible === 1 ? '' : 's') + '</strong> currently match ' + esc(scopeText) + '. Reviewer mapping is prepared from this population.</span>';
        } else {
            els.eligibilityPreview.innerHTML = '<i data-lucide="info"></i><span>Eligible employee count will be calculated when Basics and Form &amp; Scoring are saved as a draft for reviewer mapping.</span>';
        }
        icons();
    }
    function selectedConfigRow(rows, id) {
        return (rows || []).filter(function (row) { return parseInt(row.id || 0, 10) === parseInt(id || 0, 10); })[0] || {};
    }
    function renderScoringPreview() {
        if (!els.scoringPreview || !els.form) return;
        var template = selectedConfigRow(state.templates, els.form.elements.template_id ? els.form.elements.template_id.value : 0);
        var scale = selectedConfigRow((state.configuration || {}).rating_scales, els.form.elements.rating_scale_id ? els.form.elements.rating_scale_id.value : 0);
        var profile = selectedConfigRow((state.configuration || {}).weight_profiles, els.form.elements.weight_profile_id ? els.form.elements.weight_profile_id.value : 0);
        var wd = profileWeightDetails(profile, els.form.elements.attendance_weight_pct ? els.form.elements.attendance_weight_pct.value : 0);
        var totalReady = wd.available && Math.abs(wd.total - 100) < 0.01;
        var weightHtml = Object.keys(wd.weights || {}).map(function (key) { return chip(key.replace(/_/g, ' ') + ' ' + wd.weights[key] + '%', 'slate'); }).join('');
        els.scoringPreview.innerHTML = '<div class="ac-score-preview-grid">' +
            '<div class="ac-score-preview-card"><span>Template</span><strong>' + esc(template.template_name || 'Not selected') + '</strong></div>' +
            '<div class="ac-score-preview-card"><span>Rating scale</span><strong>' + esc(scale.scale_name || scale.name || (scale.id ? ('Version #' + scale.id) : 'Workflow default')) + '</strong></div>' +
            '<div class="ac-score-preview-card ' + (wd.available ? (totalReady ? 'is-total' : 'is-warn') : '') + '"><span>Effective weight total</span><strong>' + esc(wd.available ? (wd.total + '%') : 'Pending') + '</strong></div>' +
            '</div>' +
            (weightHtml ? '<div class="ac-weight-list">' + weightHtml + '</div>' : '') +
            '<div class="ac-inline-status"><i data-lucide="' + (totalReady ? 'badge-check' : 'info') + '"></i><span>' +
            (wd.available ? (totalReady ? 'Scoring totals exactly 100% and is ready for launch validation.' : 'Scoring totals ' + esc(wd.total) + '%. Publishing should remain blocked until the effective total is exactly 100%.') : 'Choose a versioned weight profile to preview the scoring mix. The server remains authoritative for publish validation.') +
            '</span></div>';
        icons();
    }
    function scheduleCheck(p) {
        var issues = [];
        function afterOrEqual(a, b, label) { if (a && b && a < b) issues.push(label); }
        if (!p.self_review_start || !p.self_review_due) issues.push('Self-review window is incomplete');
        if (!p.manager_review_start || !p.manager_review_due) issues.push('Manager-review window is incomplete');
        afterOrEqual(p.self_review_due, p.self_review_start, 'Self-review due date is before its start');
        afterOrEqual(p.manager_review_due, p.manager_review_start, 'Manager-review due date is before its start');
        if (p.self_review_due && p.manager_review_due && p.manager_review_due < p.self_review_due) issues.push('Manager-review due date is before self-review due');
        if (p.calibration_due && p.manager_review_due && p.calibration_due < p.manager_review_due) issues.push('Calibration due date is before manager-review due');
        if (p.result_publish_date && p.calibration_due && p.result_publish_date < p.calibration_due) issues.push('Result publish date is before calibration due');
        return issues;
    }
    function launchChecklist(p, wd, mapped, reviewerTotal) {
        var scopeOk = state.scopeMode === 'all' || hasSelectedScope();
        var basicsOk = !!(p.cycle_name && p.review_period_start && p.review_period_end && p.review_period_end >= p.review_period_start && scopeOk);
        var scoringOk = p.template_id > 0 && (!wd.available || Math.abs(wd.total - 100) < 0.01);
        var reviewersOk = reviewerTotal > 0 && mapped === reviewerTotal;
        var scheduleIssues = scheduleCheck(p);
        var scheduleOk = scheduleIssues.length === 0;
        return [
            { ok: basicsOk, label: 'Basics & employees', detail: basicsOk ? (state.scopeMode === 'all' ? 'All eligible employees' : 'Selected scope configured') : 'Complete review period and employee scope' },
            { ok: scoringOk, label: 'Form & scoring', detail: p.template_id <= 0 ? 'Select an appraisal template' : (wd.available ? ('Effective total ' + wd.total + '%') : 'Template selected; server will validate effective scoring') },
            { ok: reviewersOk, label: 'Reviewer mapping', detail: reviewerTotal ? (mapped + ' of ' + reviewerTotal + ' mapped') : 'Eligible employee list has not been prepared yet' },
            { ok: scheduleOk, label: 'Schedule', detail: scheduleOk ? 'Review and publication dates are ordered correctly' : scheduleIssues[0] }
        ];
    }
    function renderLaunchReadiness(p, wd, mapped, reviewerTotal) {
        if (!els.launchReadiness) return;
        var rows = launchChecklist(p, wd, mapped, reviewerTotal);
        var ready = rows.every(function (row) { return row.ok; });
        els.launchReadiness.innerHTML = '<div class="ac-launch-head"><div><strong>' + (ready ? 'Setup ready for launch review' : 'Setup needs attention') + '</strong><p>' + (ready ? 'Save this setup, then use Publish & Launch from the selected cycle to freeze configuration and generate assignments.' : 'Resolve the highlighted items before publishing the cycle.') + '</p></div>' + chip(ready ? 'Ready' : (rows.filter(function(r){return !r.ok;}).length + ' issue(s)'), ready ? 'green' : 'orange') + '</div>' +
            '<div class="ac-launch-list">' + rows.map(function (row) { return '<div class="ac-launch-item ' + (row.ok ? 'is-ok' : 'is-warn') + '"><i data-lucide="' + (row.ok ? 'check-circle-2' : 'alert-circle') + '"></i><div><strong>' + esc(row.label) + '</strong><br><span>' + esc(row.detail) + '</span></div>' + chip(row.ok ? 'Ready' : 'Check', row.ok ? 'green' : 'orange') + '</div>'; }).join('') + '</div>';
        icons();
    }
    function cyclePhase(c) {
        var st = String((c || {}).status || 'draft');
        if (st === 'draft') return 'draft';
        if (st === 'closed' || st === 'archived' || st === 'cancelled') return 'historical';
        return 'active';
    }
    function stateBanner(c) {
        var phase = cyclePhase(c), health = c.assignment_health || {}, missing = n(health.missing_reviewer_total), total = n(c.assignment_count);
        if (phase === 'draft') {
            return '<div class="ac-state-banner is-draft"><div><strong>' + (missing ? 'Setup needs attention before launch' : 'Draft cycle — review setup before launch') + '</strong><p>' + (missing ? (missing + ' employee(s) still need a valid reviewer.') : 'Confirm employee scope, scoring and reviewers, then Publish & Launch when ready.') + '</p></div>' + chip(missing ? (missing + ' issue(s)') : 'Draft', missing ? 'orange' : 'blue') + '</div>';
        }
        if (phase === 'active') {
            return '<div class="ac-state-banner is-active"><div><strong>Cycle is live</strong><p>' + total + ' assignment' + (total === 1 ? '' : 's') + ' are moving through the appraisal workflow. Use the progress summary to focus on bottlenecks.</p></div>' + chip(completionPct(c) + '% complete', 'green') + '</div>';
        }
        return '<div class="ac-state-banner"><div><strong>' + esc(c.status_label || 'Historical cycle') + '</strong><p>This cycle is no longer in normal setup. Review completion and history; use lifecycle recovery actions only when necessary.</p></div>' + chip(c.status_label || c.status, 'slate') + '</div>';
    }

    function countGroup(counts, keys) {
        var t = 0;
        (keys || []).forEach(function (k) { t += n(counts[k]); });
        return t;
    }
    function completionPct(c) {
        var total = n(c.assignment_count);
        if (total <= 0) return 0;
        var counts = c.assignment_status_counts || {};
        var done = countGroup(counts, ['published', 'finalized', 'archived']);
        return pct(done, total);
    }
    function incompleteCount(c) {
        var total = n(c.assignment_count);
        var counts = c.assignment_status_counts || {};
        var terminal = countGroup(counts, ['published', 'finalized', 'cancelled', 'archived']);
        return Math.max(0, total - terminal);
    }

    function filteredCycles() {
        var q = String(state.filters.q || '').toLowerCase();
        return (state.cycles || []).filter(function (c) {
            if (state.filters.status !== 'all' && String(c.status) !== state.filters.status) return false;
            if (state.filters.cycle_type !== 'all' && String(c.cycle_type) !== state.filters.cycle_type) return false;
            if (!q) return true;
            var hay = [c.cycle_name, c.cycle_code, c.template_name, c.status_label].join(' ').toLowerCase();
            return hay.indexOf(q) !== -1;
        });
    }

    function renderKpis() {
        var s = state.summary || {};
        var closedArchived = (state.cycles || []).filter(function (c) {
            return c.status === 'closed' || c.status === 'archived';
        }).length;
        var cards = [
            ['Total cycles', s.total_cycles || 0, 'Configured cycles', 'calendar-range', 'blue'],
            ['Draft', s.draft_cycles || 0, 'Being prepared', 'file-pen-line', 'orange'],
            ['Active', s.active_cycles || 0, 'Published / in progress', 'activity', 'green'],
            ['Assignments', s.total_assignments || 0, 'Created on publish', 'users-round', 'purple'],
            ['Closed / archived', closedArchived, 'Historical cycles in list', 'archive', 'cyan']
        ];
        els.kpis.innerHTML = cards.map(function (c) {
            return '<article class="ac-kpi-card"><div><span>' + esc(c[0]) + '</span><strong>' + esc(c[1]) + '</strong></div>' +
                '<span class="ac-icon ' + c[4] + '"><i data-lucide="' + c[3] + '"></i></span>' +
                '<small>' + esc(c[2]) + '</small></article>';
        }).join('');
    }

    function renderList() {
        var rows = filteredCycles();
        els.count.textContent = rows.length + ' shown';
        if (state.loading && !state.cycles.length) { els.list.innerHTML = hrmsLoadingHtml('panel', 'Loading cycles'); return; }
        if (!state.cycles.length) { els.list.innerHTML = '<div class="erp-empty">No cycles yet. Create a draft cycle to start the workflow.</div>'; return; }
        if (!rows.length) { els.list.innerHTML = '<div class="erp-empty">No cycles match the current filters.</div>'; return; }
        els.list.innerHTML = rows.map(function (c) {
            var act = state.selected && String(state.selected.id) === String(c.id) ? ' active' : '';
            var health = c.assignment_health || {}, summary = c.reviewer_summary || {};
            var missing = n(health.missing_reviewer_total || summary.missing_reviewer_total);
            var eligible = n(health.eligible_total || summary.eligible_total);
            var ready = n(summary.ready_total || Math.max(0, eligible - missing));
            var prog = completionPct(c), phase = cyclePhase(c), healthHtml = '';
            if (phase === 'draft') {
                healthHtml = '<div class="ac-cycle-health">' + chip((eligible || 0) + ' eligible', 'blue') + chip(ready + '/' + (eligible || 0) + ' reviewers', missing ? 'orange' : 'green') + '<span class="ac-cycle-health-note ' + (missing ? 'warn' : '') + '">' + (missing ? (missing + ' setup issue(s)') : 'Ready for launch review') + '</span></div>';
            } else {
                healthHtml = '<div class="ac-cycle-health">' + chip((c.assignment_count || 0) + ' assignments', 'blue') + '<progress class="ac-progress-mini" max="100" value="' + esc(prog) + '" title="Completion" aria-label="Cycle completion"></progress><span class="ac-cycle-meta">' + esc(prog) + '%</span>' + (missing ? '<span class="ac-cycle-health-note warn">' + esc(missing) + ' reviewer issue(s)</span>' : '') + '</div>';
            }
            return '<button type="button" class="ac-cycle-item' + act + '" data-ac-cycle="' + esc(c.id) + '">' +
                '<div class="ac-cycle-top"><div class="ac-cycle-main"><span class="ac-icon ' + tone(c.status) + '"><i data-lucide="calendar-days"></i></span>' +
                '<div><div class="ac-cycle-name">' + esc(c.cycle_name) + '</div><div class="ac-cycle-meta">' + esc(c.cycle_code) + ' · ' + esc(c.review_period_start_label || '—') + ' → ' + esc(c.review_period_end_label || '—') + '</div></div></div>' + chip(c.status_label || c.status, tone(c.status)) + '</div>' +
                '<div class="ac-cycle-foot">' + healthHtml + '</div></button>';
        }).join('');
    }

    function scopeChips(s) {
        s = s || {};
        var nAll = (s.branch_ids || []).length + (s.department_ids || []).length + (s.designation_ids || []).length + (s.employee_types || []).length;
        if (!nAll) return chip('All active employees', 'green');
        return chip((s.branch_ids || []).length + ' branches', 'blue') +
            chip((s.department_ids || []).length + ' departments', 'purple') +
            chip((s.designation_ids || []).length + ' designations', 'cyan') +
            chip((s.employee_types || []).length + ' types', 'orange');
    }

    function reviewerOptions(current) {
        var html = '<option value="0">Select reviewer</option>';
        (state.reviewerCandidates || []).forEach(function (r) {
            var selected = String(r.id) === String(current || 0) ? ' selected' : '';
            html += '<option value="' + esc(r.id) + '"' + selected + '>' + esc(r.label || r.display_name || ('User #' + r.id)) + '</option>';
        });
        return html;
    }

    function reviewerLabelForId(id) {
        id = parseInt(id || 0, 10) || 0;
        if (id <= 0) return '';
        var found = (state.reviewerCandidates || []).filter(function (r) { return parseInt(r.id, 10) === id; })[0];
        if (found) return found.label || found.display_name || ('User #' + id);
        return 'User #' + id;
    }

    /** Compact select: only current value. Full candidate list expands on focus (lazy). */
    function lazyReviewerSelectHtml(employeeId, currentId, currentLabel, attrName) {
        currentId = parseInt(currentId || 0, 10) || 0;
        attrName = attrName || 'data-ac-wizard-reviewer-select';
        var label = currentLabel || reviewerLabelForId(currentId);
        var html = '<select class="erp-select ac-reviewer-select" ' + attrName + ' data-ac-lazy-reviewer="1" data-employee-id="' + esc(employeeId) + '">';
        html += '<option value="0">Select reviewer</option>';
        if (currentId > 0) {
            html += '<option value="' + esc(currentId) + '" selected>' + esc(label || ('User #' + currentId)) + '</option>';
        }
        html += '</select>';
        return html;
    }

    function expandLazyReviewerSelect(select) {
        if (!select || select.getAttribute('data-expanded') === '1') return;
        var current = select.value;
        select.innerHTML = reviewerOptions(current);
        select.value = current;
        select.setAttribute('data-expanded', '1');
    }

    function collapseLazyReviewerSelect(select) {
        if (!select || select.getAttribute('data-expanded') !== '1') return;
        var current = parseInt(select.value || '0', 10) || 0;
        var label = select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : reviewerLabelForId(current);
        select.innerHTML = '<option value="0">Select reviewer</option>' + (current > 0 ? '<option value="' + esc(current) + '" selected>' + esc(label) + '</option>' : '');
        select.removeAttribute('data-expanded');
    }

    function buildBulkReviewerOptions(selected) {
        return reviewerOptions(selected || 0).replace('>Select reviewer<', '>Choose reviewer for visible employees<');
    }

    function renderReviewerBoard(c) {
        var rows = c.reviewer_preview || [];
        var sum = c.reviewer_summary || {};
        var html = '<div class="ac-section"><div class="ac-section-head"><div><h4>Reviewer readiness</h4>' +
            '<p>Reviewers must be active HRMS users. Missing reviewers can block a clean publish.</p></div>' +
            chip((sum.ready_total || 0) + ' ready', 'green') + '</div>' +
            '<div class="ac-chip-row">' +
            chip((sum.eligible_total || 0) + ' eligible', 'blue') +
            chip((sum.missing_reviewer_total || 0) + ' missing', 'orange') +
            chip((sum.manual_override_total || 0) + ' override', 'purple') +
            chip((sum.self_reviewer_total || 0) + ' conflict', 'orange') +
            '</div>';
        if (!rows.length) {
            html += '<div class="ac-reviewer-empty">No eligible employees for this scope and template. Adjust scope or template applicability.</div></div>';
            return html;
        }
        html += '<div class="ac-publish-note">Save reviewer overrides before publishing. Mapping is cycle-specific and applied when assignments are generated or synced.</div><div class="ac-reviewer-board">';
        html += rows.map(function (r) {
            var warn = r.reviewer_status_key !== 'ready';
            var source = r.is_manual_override ? 'Manual override' : (r.reviewer_source === 'department_manager' ? 'Department manager' : 'Not mapped');
            return '<div class="ac-reviewer-row ' + (warn ? 'warning' : '') + '"><div>' +
                '<div class="ac-person-name">' + esc(r.employee_name || 'Employee') + '</div>' +
                '<div class="ac-person-meta">' + esc(r.employee_code || '') + ' · ' + esc(r.department_name || '') + ' · ' + esc(r.designation_name || '') + '</div>' +
                '<div class="ac-reviewer-source">' + esc(source) + ' · ' + esc(r.reviewer_status_label || 'Ready') + '</div></div><div>' +
                (canManage
                    ? lazyReviewerSelectHtml(r.employee_user_id, r.reviewer_user_id, r.reviewer_name, 'data-ac-reviewer-select')
                    : '<div class="ac-person-name">' + esc(r.reviewer_name || 'Not mapped') + '</div>') +
                '</div><div class="ac-reviewer-actions">' + chip(r.reviewer_status_label || 'Ready', reviewerTone(r.reviewer_status_key)) +
                (canManage ? '<button type="button" class="erp-btn" data-ac-reviewer-save data-employee-id="' + esc(r.employee_user_id) + '"><i data-lucide="save"></i> Save</button>' : '') +
                '</div></div>';
        }).join('');
        html += '</div></div>';
        return html;
    }

    function renderCompletion(c) {
        var counts = c.assignment_status_counts || {};
        var total = n(c.assignment_count);
        var notStarted = countGroup(counts, ['not_started', '']);
        var selfProg = countGroup(counts, ['self_draft', 'self_submitted', 'sent_back_to_employee', 'manager_draft', 'manager_submitted', 'hr_calibration', 'finalized', 'published']);
        var mgrProg = countGroup(counts, ['manager_submitted', 'hr_calibration', 'finalized', 'published']);
        var calProg = countGroup(counts, ['hr_calibration', 'finalized', 'published']);
        var finalProg = countGroup(counts, ['finalized', 'published']);
        var incomplete = incompleteCount(c);
        function meter(label, part) {
            var p = pct(part, total);
            return '<div class="ac-meter-row"><div class="ac-meter-head"><strong>' + esc(label) + '</strong><span>' + esc(part) + ' / ' + esc(total) + ' · ' + esc(p) + '%</span></div>' +
                '<progress class="ac-meter" max="100" value="' + esc(p) + '" aria-label="' + esc(label) + ' completion"></progress></div>';
        }
        return '<div class="ac-section"><div class="ac-section-head"><div><h4>Completion summary</h4>' +
            '<p>Assignment progress for this cycle. Incomplete count uses non-terminal statuses.</p></div>' +
            chip(incomplete + ' incomplete', incomplete ? 'orange' : 'green') + '</div>' +
            '<div class="ac-chip-row">' +
            chip(total + ' total', 'blue') +
            chip(notStarted + ' not started', 'slate') +
            chip(n(counts.self_submitted) + ' self submitted', 'green') +
            chip(n(counts.manager_submitted) + ' manager submitted', 'purple') +
            chip(n(counts.published) + ' published', 'cyan') +
            '</div>' +
            (total > 0
                ? meter('Self-review reached', selfProg) + meter('Manager-review reached', mgrProg) + meter('Calibration+ reached', calProg) + meter('Finalized / published', finalProg)
                : '<p class="ac-help">Assignments appear after publish.</p>') +
            '</div>';
    }

    function lifecycleActions(c) {
        if (!canManage) return '';
        var st = String(c.status || ''), primary = [], more = [];
        if (st === 'archived') return '<div class="ac-section"><p class="ac-help">Archived cycles are read-only.</p></div>';
        if (st === 'draft') {
            primary.push('<button type="button" class="erp-btn" data-ac-edit="' + esc(c.id) + '"><i data-lucide="pencil"></i> Continue Setup</button>');
            primary.push('<button type="button" class="erp-btn primary" data-ac-publish="' + esc(c.id) + '"><i data-lucide="rocket"></i> Publish &amp; Launch</button>');
            more.push('<button type="button" class="erp-btn danger" data-ac-cycle-op="cancel" data-ac-cycle-id="' + esc(c.id) + '"><i data-lucide="ban"></i> Cancel cycle</button>');
        } else if (['published','self_review_open','manager_review_open','calibration','finalized','results_published'].indexOf(st) >= 0) {
            if (st === 'published' || st === 'self_review_open') primary.push('<button type="button" class="erp-btn" data-ac-publish="' + esc(c.id) + '"><i data-lucide="refresh-cw"></i> Sync Assignments</button>');
            primary.push('<button type="button" class="erp-btn" data-ac-cycle-op="close" data-ac-cycle-id="' + esc(c.id) + '"><i data-lucide="lock"></i> Close cycle</button>');
            if (canForceClose && ep.forceClose) more.push('<button type="button" class="erp-btn danger" data-ac-cycle-op="forceClose" data-ac-cycle-id="' + esc(c.id) + '"><i data-lucide="shield-alert"></i> Force Close</button>');
            if (['published','self_review_open','manager_review_open','calibration'].indexOf(st) >= 0) more.push('<button type="button" class="erp-btn danger" data-ac-cycle-op="cancel" data-ac-cycle-id="' + esc(c.id) + '"><i data-lucide="ban"></i> Cancel cycle</button>');
            if (st === 'results_published' || st === 'finalized') more.push('<button type="button" class="erp-btn" data-ac-cycle-op="archive" data-ac-cycle-id="' + esc(c.id) + '"><i data-lucide="archive"></i> Archive</button>');
        } else if (st === 'closed' || st === 'cancelled') {
            primary.push('<button type="button" class="erp-btn" data-ac-cycle-op="reopen" data-ac-cycle-id="' + esc(c.id) + '"><i data-lucide="rotate-ccw"></i> Reopen cycle</button>');
            more.push('<button type="button" class="erp-btn" data-ac-cycle-op="archive" data-ac-cycle-id="' + esc(c.id) + '"><i data-lucide="archive"></i> Archive</button>');
        }
        return '<div class="ac-section"><div class="ac-section-head"><div><h4>Cycle actions</h4><p>Primary actions match the current stage. Recovery and destructive actions stay under More.</p></div></div>' +
            '<div class="ac-action-row">' + primary.join('') + (more.length ? '<details class="ac-more-actions"><summary class="erp-btn"><i data-lucide="ellipsis"></i> More</summary><div class="ac-more-panel">' + more.join('') + '</div></details>' : '') + '</div></div>';
    }

    function renderPreview() {
        var c = state.selected;
        if (!c) { els.previewChip.textContent = 'No selection'; els.preview.innerHTML = '<div class="erp-empty">Select a cycle from the list to open its detail.</div>'; return; }
        els.previewChip.textContent = c.status_label || c.status || 'Selected';
        var health = c.assignment_health || {}, warnings = health.warnings || [], warn = warnings.length, prev = c.assignments_preview || [], phase = cyclePhase(c), html = '';
        html += '<div class="ac-preview-headline"><div class="ac-preview-title"><span class="ac-icon blue"><i data-lucide="calendar-range"></i></span><div><div class="ac-cycle-name">' + esc(c.cycle_name) + '</div><div class="ac-cycle-meta">' + esc(c.cycle_code) + ' · ' + esc(c.cycle_type_label || c.cycle_type || '') + '</div></div></div>' + chip(c.status_label || c.status, tone(c.status)) + '</div>';
        html += stateBanner(c);

        if (phase === 'draft') {
            html += '<div class="ac-section"><div class="ac-section-head"><div><h4>Launch readiness</h4><p>Resolve setup blockers before publishing and generating assignments.</p></div>' + chip(warn ? warn + ' warning(s)' : 'Ready for review', warn ? 'orange' : 'green') + '</div><div class="ac-detail-grid">' +
                '<div class="ac-detail-card"><span>Eligible</span><strong>' + esc(health.eligible_total || 0) + '</strong></div><div class="ac-detail-card"><span>Reviewers ready</span><strong>' + esc(Math.max(0,n(health.eligible_total)-n(health.missing_reviewer_total))) + ' / ' + esc(health.eligible_total || 0) + '</strong></div><div class="ac-detail-card"><span>Missing reviewer</span><strong>' + esc(health.missing_reviewer_total || 0) + '</strong></div><div class="ac-detail-card"><span>Manual overrides</span><strong>' + esc(health.manual_override_total || 0) + '</strong></div></div>' +
                (warn ? '<div class="ac-chip-row">' + warnings.map(function (w) { return chip(w,'orange'); }).join('') + '</div>' : '<div class="ac-inline-status"><i data-lucide="check-circle-2"></i><span>No reviewer/eligibility warnings are currently reported. Use Publish &amp; Launch to run authoritative server validation.</span></div>') + '</div>';
        } else {
            html += '<div class="ac-section"><div class="ac-section-head"><div><h4>Workflow stage</h4><p>Current position in the appraisal lifecycle.</p></div></div>' + renderStages(c) + '</div>';
            html += renderCompletion(c);
        }

        html += '<div class="ac-section"><div class="ac-section-head"><div><h4>Cycle configuration</h4><p>Review period, template, deadlines and employee population.</p></div></div><div class="ac-detail-grid">' +
            '<div class="ac-detail-card"><span>Review period</span><strong>' + esc(c.review_period_start_label) + ' → ' + esc(c.review_period_end_label) + '</strong></div><div class="ac-detail-card"><span>Template</span><strong>' + esc(c.template_name || 'Not selected') + '</strong></div><div class="ac-detail-card"><span>Self review</span><strong>' + esc(c.self_review_start_label) + ' → ' + esc(c.self_review_due_label) + '</strong></div><div class="ac-detail-card"><span>Manager review</span><strong>' + esc(c.manager_review_start_label) + ' → ' + esc(c.manager_review_due_label) + '</strong></div><div class="ac-detail-card"><span>Calibration due</span><strong>' + esc(c.calibration_due_label) + '</strong></div><div class="ac-detail-card"><span>Target publish</span><strong>' + esc(c.result_publish_date_label) + '</strong></div></div><div class="ac-chip-row">' + scopeChips(c.assignment_scope) + '</div></div>';

        if (phase === 'draft') html += renderReviewerBoard(c);
        else html += '<details class="ac-disclosure"><summary><span>Reviewer mapping &amp; exceptions</span>' + chip((health.missing_reviewer_total || 0) + ' missing', health.missing_reviewer_total ? 'orange' : 'green') + '</summary><div class="ac-disclosure-body">' + renderReviewerBoard(c) + '</div></details>';

        if (prev.length) {
            var list='<div class="ac-preview-list">' + prev.map(function (p) { var reopenBtn=canManage?'<button type="button" class="erp-btn" data-ac-assignment-reopen="' + esc(p.id) + '" data-ac-employee-name="' + esc(p.display_name || p.employee_name || '') + '" data-ac-assignment-status="' + esc(p.status_label || p.status || '') + '"><i data-lucide="unlock"></i> Reopen</button>':''; return '<div class="ac-preview-person"><div><div class="ac-person-name">' + esc(p.display_name || p.employee_name || 'Employee') + '</div><div class="ac-person-meta">' + esc(p.employee_code || '') + ' · ' + esc(p.department_name || '') + ' · Reviewer: ' + esc(p.reviewer_name || 'Not mapped') + '</div></div><div class="ac-reviewer-actions">' + chip(p.status_label || 'Not started','slate') + reopenBtn + '</div></div>'; }).join('') + '</div>';
            html += '<details class="ac-disclosure"><summary><span>Employee assignment sample</span>' + chip(prev.length + ' shown','blue') + '</summary><div class="ac-disclosure-body"><p class="ac-help">Reopen is an exception/recovery action. Previous answers are preserved and downstream actions are not reversed automatically.</p>' + list + '</div></details>';
        }
        html += lifecycleActions(c);
        els.preview.innerHTML = html;
        icons();
    }

    function updateScopeCounts() {
        if (!els.scopeCounts) return;
        if (state.scopeMode === 'all') { els.scopeCounts.innerHTML = chip('All eligible employees', 'green'); return; }
        var keys = ['branch_ids', 'department_ids', 'designation_ids', 'employee_types'];
        var labels = { branch_ids: 'Branches', department_ids: 'Departments', designation_ids: 'Designations', employee_types: 'Types' };
        var chips = keys.map(function (k) {
            var c = page.querySelectorAll('[data-scope-key="' + k + '"]:checked').length;
            return chip(labels[k] + ': ' + c, c ? 'blue' : 'slate');
        });
        els.scopeCounts.innerHTML = chips.join('');
    }

    function renderTemplateOptions() {
        els.template.innerHTML = '<option value="0">Select active template</option>' +
            (state.templates || []).map(function (t) {
                return '<option value="' + esc(t.id) + '">' + esc(t.template_name) + ' · ' + esc(t.template_code) + '</option>';
            }).join('');
    }

    function renderScope() {
        function box(title, key, rows) {
            rows = rows || [];
            return '<div class="ac-scope-box" data-scope-box="' + esc(key) + '"><h4>' + esc(title) + '</h4>' +
                '<div class="ac-scope-tools"><input class="erp-input" type="search" data-scope-filter="' + esc(key) + '" placeholder="Search…">' +
                '<button type="button" class="erp-btn" data-scope-all="' + esc(key) + '">Select all</button></div>' +
                '<div class="ac-check-list">' +
                (rows.length
                    ? rows.map(function (r) {
                        return '<label class="ac-check" data-scope-label="' + esc(String(r.label || '').toLowerCase()) + '">' +
                            '<input type="checkbox" data-scope-key="' + esc(key) + '" value="' + esc(r.id) + '"><span>' + esc(r.label || 'Item') + '</span></label>';
                    }).join('')
                    : '<div class="ac-help">No records found.</div>') +
                '</div><p class="ac-help">Leave empty for all ' + esc(title.toLowerCase()) + '.</p></div>';
        }
        els.scope.innerHTML =
            box('Branches', 'branch_ids', state.lookups.branches) +
            box('Departments', 'department_ids', state.lookups.departments) +
            box('Designations', 'designation_ids', state.lookups.designations) +
            '<div class="ac-scope-box" data-scope-box="employee_types"><h4>Employee types</h4>' +
            '<div class="ac-check-list">' +
            '<label class="ac-check"><input type="checkbox" data-scope-key="employee_types" value="full_time"><span>Full time</span></label>' +
            '<label class="ac-check"><input type="checkbox" data-scope-key="employee_types" value="part_time"><span>Part time</span></label>' +
            '<label class="ac-check"><input type="checkbox" data-scope-key="employee_types" value="contract"><span>Contract</span></label>' +
            '<label class="ac-check"><input type="checkbox" data-scope-key="employee_types" value="intern"><span>Intern</span></label>' +
            '</div><p class="ac-help">Leave empty for all employee types.</p></div>';
        updateScopeCounts();
    }

    function render() {
        renderKpis();
        renderTemplateOptions();
        renderScope();
        renderList();
        renderPreview();
        icons();
    }

    function load() {
        if (!ep.data) {
            els.list.innerHTML = '<div class="erp-empty">Cycles data endpoint is not configured.</div>';
            return;
        }
        state.loading = true;
        els.list.innerHTML = hrmsLoadingHtml('panel', 'Loading cycles');
        // Load full list; search/status/type filter client-side so KPIs stay accurate.
        var loadUrl = new URL(ep.data, location.origin);
        if (initialCycleId > 0) loadUrl.searchParams.set('cycle_id', String(initialCycleId));
        req(loadUrl.toString()).then(function (d) {
            state.loading = false;
            state.cycles = d.cycles || [];
            state.selected = d.selected_cycle || null;
            state.lookups = d.lookups || {};
            state.templates = d.templates || [];
            state.reviewerCandidates = d.reviewer_candidates || [];
            state.configuration = d.configuration_catalog || state.configuration;
            state.summary = d.summary || {};
            render();
        }).catch(function (e) {
            state.loading = false;
            els.kpis.innerHTML = '<article class="ac-kpi-card"><div><span>Error</span><strong>—</strong></div><span class="ac-icon red"><i data-lucide="triangle-alert"></i></span><small>' + esc(e.message) + '</small></article>';
            els.list.innerHTML = '<div class="erp-empty">Unable to load cycles: ' + esc(e.message) + '</div>';
            els.preview.innerHTML = '<div class="erp-empty">Fix the load error, then reload.</div>';
            toast(e.message, true);
            icons();
        });
    }

    function select(id) {
        var u = new URL(ep.data, location.origin);
        u.searchParams.set('cycle_id', id);
        req(u.toString()).then(function (d) {
            state.selected = d.selected_cycle;
            state.reviewerCandidates = d.reviewer_candidates || state.reviewerCandidates;
            state.configuration = d.configuration_catalog || state.configuration;
            if (d.cycles) state.cycles = d.cycles;
            if (d.summary) state.summary = d.summary;
            renderList();
            renderPreview();
            icons();
        }).catch(function (e) { toast(e.message, true); });
    }

    function renderConfigurationOptions() {
        var scales = (state.configuration && state.configuration.rating_scales) || [];
        var profiles = (state.configuration && state.configuration.weight_profiles) || [];
        if (els.ratingScale) els.ratingScale.innerHTML = '<option value="0">Current workflow scale</option>' + scales.map(function (row) { return '<option value="' + esc(row.id || 0) + '">' + esc((row.scale_name || 'Rating Scale') + ' · v' + (row.version_no || 1) + (row.is_locked ? ' · Locked' : '')) + '</option>'; }).join('');
        if (els.weightProfile) els.weightProfile.innerHTML = '<option value="0">Current workflow weights</option>' + profiles.map(function (row) { return '<option value="' + esc(row.id || 0) + '">' + esc((row.profile_name || 'Weight Profile') + ' · v' + (row.version_no || 1) + (row.is_locked ? ' · Locked' : '')) + '</option>'; }).join('');
    }
    function applyWizardShell(step) {
        state.wizardStep = Math.max(1, Math.min(4, parseInt(step || 1, 10) || 1));
        page.querySelectorAll('[data-ac-wizard-panel]').forEach(function (panel) {
            var n = parseInt(panel.getAttribute('data-ac-wizard-panel'), 10);
            var show = n === state.wizardStep;
            panel.hidden = !show;
            if (show) panel.removeAttribute('hidden');
            else panel.setAttribute('hidden', 'hidden');
        });
        page.querySelectorAll('[data-ac-wizard-jump]').forEach(function (button) {
            var n = parseInt(button.getAttribute('data-ac-wizard-jump'), 10);
            button.classList.toggle('is-active', n === state.wizardStep);
            button.classList.toggle('is-done', n < state.wizardStep);
        });
        if (els.wizardCount) els.wizardCount.textContent = 'Step ' + state.wizardStep + ' of 4';
        if (els.wizardBack) els.wizardBack.hidden = state.wizardStep === 1;
        if (els.wizardNext) els.wizardNext.hidden = state.wizardStep === 4;
        if (els.wizardSave) els.wizardSave.hidden = state.wizardStep !== 4;
    }

    /**
     * Sole owner of wizard step chrome. Step 3 row paint is opt-in so callers can
     * paint the shell, yield a frame, then render once.
     */
    function setWizardStep(step, options) {
        options = options || {};
        state.wizardStepCallCount += 1;
        wizardTrace('setWizardStep.start', { requested: step, skipRender: !!options.skipRender });
        applyWizardShell(step);
        wizardTrace('setWizardStep.shell', { activeStep: state.wizardStep });

        if (state.wizardStep === 2 && !options.skipRender) renderScoringPreview();
        if (state.wizardStep === 3 && !options.skipRender) renderWizardReviewers();
        if (state.wizardStep === 4 && !options.skipRender) renderWizardSummary();

        try {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                if (els.drawer && options.scopeIcons !== false) {
                    try { window.lucide.createIcons({ root: els.drawer }); }
                    catch (e1) { window.lucide.createIcons(); }
                } else {
                    window.lucide.createIcons();
                }
            }
        } catch (ignoreIcons) {}
        wizardTrace('setWizardStep.complete', { activeStep: state.wizardStep });
    }

    function waitAnimationFrame() {
        return new Promise(function (resolve) {
            if (typeof requestAnimationFrame === 'function') {
                requestAnimationFrame(function () { requestAnimationFrame(function () { resolve(); }); });
            } else {
                setTimeout(resolve, 32);
            }
        });
    }

    function transitionToReviewerStep() {
        wizardTrace('T1 next.click start');
        if (state.busy) {
            wizardTrace('T1 aborted — already busy');
            return Promise.resolve();
        }
        if ((parseInt(els.form.elements.template_id.value || '0', 10) || 0) <= 0) {
            toast('Select an appraisal template.', true);
            return Promise.reject(new Error('Template required'));
        }
        wizardTrace('T2 step2 validation complete');
        setBusy(true);
        state.wizardRenderCount = 0;
        state.wizardStepCallCount = 0;
        return prepareReviewerStep()
            .then(function () {
                wizardTrace('T6 reviewer data assigned', {
                    rows: ((state.selected && state.selected.reviewer_preview) || []).length,
                    candidates: (state.reviewerCandidates || []).length
                });
                wizardTrace('T14 setWizardStep(3) start — shell only');
                setWizardStep(3, { skipRender: true });
                wizardTrace('T16 DOM step visibility updated');
                return waitAnimationFrame();
            })
            .then(function () {
                wizardTrace('T7/T8 prepare+render after paint');
                renderWizardReviewers();
                wizardTrace('T12/T13 render+prepare COMPLETE');
                wizardTrace('T17 setWizardStep(3) COMPLETE');
            })
            .catch(function (err) {
                wizardTrace('transitionToReviewerStep.catch', { message: (err && err.message) || String(err) });
                toast((err && err.message) || 'Unable to prepare reviewer list.', true);
                throw err;
            })
            .then(function () {
                wizardTrace('transitionToReviewerStep.success');
            }, function () { /* catch already toasted */ })
            .then(function () {
                setBusy(false);
                wizardTrace('T18 setBusy(false) finally');
            });
    }
    function collectWizardReviewers() {
        var rows=[];
        page.querySelectorAll('[data-ac-wizard-reviewer-select]').forEach(function (select) { var employeeId=parseInt(select.getAttribute('data-employee-id')||'0',10)||0; var reviewerId=parseInt(select.value||'0',10)||0; if (employeeId>0 && reviewerId>0) rows.push({employee_user_id:employeeId,reviewer_user_id:reviewerId,reason:'Assigned in cycle creation wizard'}); });
        return rows;
    }
    function renderWizardReviewers() {
        if (!els.wizardReviewers) return;
        state.wizardRenderCount += 1;
        var generation = ++state._reviewerRenderGeneration;
        var started = (window.performance && performance.now) ? performance.now() : Date.now();
        wizardTrace('T8 renderWizardReviewers.start', { generation: generation, callIndex: state.wizardRenderCount });
        var rows = (state.selected && state.selected.reviewer_preview) || [];

        // Disconnect observer so innerHTML does not re-enter populate tools mid-paint.
        if (typeof page._acDisconnectReviewerObserver === 'function') {
            page._acDisconnectReviewerObserver();
        }

        if (!rows.length) {
            els.wizardReviewers.innerHTML = '<div class="ac-reviewer-empty">Save the draft from Form &amp; Scoring to calculate eligible employees.</div>';
            if (els.wizardReviewerCount) els.wizardReviewerCount.textContent = '0 mapped';
            if (typeof page._acReconnectReviewerObserver === 'function') page._acReconnectReviewerObserver();
            if (typeof page._acPopulateReviewerTools === 'function') page._acPopulateReviewerTools();
            wizardTrace('T12 renderWizardReviewers.complete.empty');
            return;
        }

        // O(N) DOM: each row gets only the current reviewer option. Candidates expand lazily on focus.
        var html = rows.map(function (r) {
            var reviewerId = parseInt(r.reviewer_user_id || 0, 10) || 0;
            var conflict = r.reviewer_status_key === 'self_reviewer' || r.reviewer_status_key === 'inactive_reviewer';
            var status = conflict ? 'conflict' : (r.is_manual_override ? 'override' : (reviewerId > 0 ? 'ready' : 'missing'));
            var source = r.is_manual_override ? 'Manual override' : (r.reviewer_source === 'department_manager' ? 'Suggested from department manager' : (reviewerId > 0 ? 'Suggested reviewer' : 'No reviewer suggested'));
            var statusLabel = conflict ? (r.reviewer_status_label || 'Invalid reviewer') : (reviewerId > 0 ? (r.is_manual_override ? 'Override selected' : 'Reviewer selected') : 'Needs reviewer');
            return '<div class="ac-reviewer-row ' + (reviewerId > 0 && !conflict ? '' : 'warning') + '" data-ac-reviewer-row data-reviewer-status="' + status + '" data-original-status-key="' + esc(r.reviewer_status_key || '') + '" data-initial-reviewer-id="' + esc(reviewerId) + '" data-is-override="' + (r.is_manual_override ? '1' : '0') + '" data-employee-name="' + esc(String(r.employee_name || '').toLowerCase()) + '" data-employee-code="' + esc(String(r.employee_code || '').toLowerCase()) + '" data-department="' + esc(String(r.department_name || '').toLowerCase()) + '">' +
                '<label class="ac-reviewer-person"><input type="checkbox" data-ac-reviewer-pick checked><span><span class="ac-person-name">' + esc(r.employee_name || 'Employee') + '</span><span class="ac-person-meta">' + esc([r.employee_code || '', r.department_name || '', r.designation_name || ''].filter(Boolean).join(' · ')) + '</span><span class="ac-reviewer-source"><strong>Source:</strong> ' + esc(source) + '</span></span></label>' +
                lazyReviewerSelectHtml(r.employee_user_id, reviewerId, r.reviewer_name, 'data-ac-wizard-reviewer-select') +
                '<span class="erp-chip ' + (reviewerId > 0 && !conflict ? 'green' : 'orange') + '">' + esc(statusLabel) + '</span></div>';
        }).join('');

        els.wizardReviewers.innerHTML = html;
        wizardTrace('T9 render HTML complete', { rows: rows.length, optionNodes: els.wizardReviewers.querySelectorAll('option').length });

        if (els.wizardReviewerCount) {
            els.wizardReviewerCount.textContent = rows.filter(function (r) { return parseInt(r.reviewer_user_id || 0, 10) > 0; }).length + ' of ' + rows.length + ' mapped';
        }

        if (typeof page._acReconnectReviewerObserver === 'function') page._acReconnectReviewerObserver();
        if (typeof page._acPopulateReviewerTools === 'function') {
            page._acPopulateReviewerTools();
            wizardTrace('T10/T11 reviewer tools hydrate complete');
        }

        var ended = (window.performance && performance.now) ? performance.now() : Date.now();
        var perf = (state.selected && state.selected.reviewer_perf) || {};
        var optionCount = els.wizardReviewers.querySelectorAll('option').length;
        try {
            console.info('[appraisal-wizard] step3 render', {
                rows: rows.length,
                candidates: (state.reviewerCandidates || []).length,
                render_ms: Math.round((ended - started) * 100) / 100,
                preview_ms: perf.preview_ms || null,
                loader: perf.loader || null,
                unique_reviewer_ids: perf.unique_reviewer_ids || null,
                option_nodes: optionCount,
                render_call_index: state.wizardRenderCount,
                generation: generation
            });
        } catch (ignore) {}
        wizardTrace('T12 renderWizardReviewers.COMPLETE', {
            option_nodes: optionCount,
            expected_max_options: rows.length * 2,
            render_call_index: state.wizardRenderCount
        });
    }

    function profileWeightDetails(profile, attendanceOverride) {
        var cfg = profile && profile.configuration ? profile.configuration : {};
        var weights = {};
        if (cfg.weights && typeof cfg.weights === 'object' && !Array.isArray(cfg.weights)) weights = Object.assign({}, cfg.weights);
        else {
            ['self_review','manager_review','kra_target','competency','attendance','behavior','hr_calibration','quality','team_performance','leadership','process_control','people_development'].forEach(function (key) {
                if (cfg[key] != null && !isNaN(parseFloat(cfg[key]))) weights[key] = parseFloat(cfg[key]);
            });
        }
        var hasBaseWeights = Object.keys(weights).length > 0;
        if (attendanceOverride != null && attendanceOverride !== '' && !isNaN(parseFloat(attendanceOverride))) weights.attendance = parseFloat(attendanceOverride);
        var total = Object.keys(weights).reduce(function (sum, key) { return sum + (parseFloat(weights[key]) || 0); }, 0);
        return { weights: weights, total: Math.round(total * 100) / 100, available: hasBaseWeights };
    }
    function renderWizardSummary() {
        if (!els.wizardSummary) return;
        var p=payload(), mapped=collectWizardReviewers().length, total=(state.selected && state.selected.reviewer_preview || []).length;
        var template=selectedConfigRow(state.templates,p.template_id);
        var profile=selectedConfigRow((state.configuration && state.configuration.weight_profiles)||[],p.weight_profile_id);
        var scale=selectedConfigRow((state.configuration && state.configuration.rating_scales)||[],p.rating_scale_id);
        var wd=profileWeightDetails(profile,p.attendance_weight_pct);
        var valid=wd.available && Math.abs(wd.total-100)<0.01;
        var weights=Object.keys(wd.weights).map(function(key){return '<span class="erp-chip slate">' + esc(key.replace(/_/g,' ')) + ' ' + esc(wd.weights[key]) + '%</span>';}).join('');
        renderLaunchReadiness(p,wd,mapped,total);
        els.wizardSummary.innerHTML=
            '<div class="ac-wizard-summary-grid">' +
            '<div class="ac-detail-card"><span>Cycle</span><strong>' + esc(p.cycle_name || 'Not entered') + '</strong></div>' +
            '<div class="ac-detail-card"><span>Employee scope</span><strong>' + esc(state.scopeMode === 'all' ? 'All eligible employees' : (page.querySelectorAll('[data-scope-key]:checked').length + ' scope selections')) + '</strong></div>' +
            '<div class="ac-detail-card"><span>Template</span><strong>' + esc(template.template_name || 'Not selected') + '</strong></div>' +
            '<div class="ac-detail-card"><span>Rating scale</span><strong>' + esc(scale.scale_name || scale.name || 'Workflow default') + '</strong></div>' +
            '<div class="ac-detail-card"><span>Reviewers</span><strong>' + esc(mapped + ' of ' + total + ' mapped') + '</strong></div>' +
            '<div class="ac-detail-card"><span>Weight total</span><strong>' + esc(wd.available ? (wd.total + '%') : 'Validation pending') + '</strong></div>' +
            '<div class="ac-detail-card"><span>Review period</span><strong>' + esc((p.review_period_start||'—') + ' to ' + (p.review_period_end||'—')) + '</strong></div>' +
            '<div class="ac-detail-card"><span>Target publish</span><strong>' + esc(p.result_publish_date || 'Not set') + '</strong></div>' +
            '</div>' +
            (weights ? '<div class="ac-summary-weights">' + weights + '</div>' : '') +
            '<div class="ac-inline-status"><i data-lucide="' + (valid ? 'shield-check' : 'info') + '"></i><span>Saving keeps the cycle in its current setup state. <strong>Publish &amp; Launch</strong> is the separate action that freezes configuration and generates/synchronizes assignments.</span></div>';
        icons();
    }

    /** Data-only: save Step 2 draft and load reviewer_preview. Does NOT render or change wizard step. */
    function prepareReviewerStep() {
        var p = payload();
        if (!p.cycle_name || p.template_id <= 0) {
            toast('Complete cycle basics and choose a template first.', true);
            return Promise.reject(new Error('Cycle basics incomplete.'));
        }
        var url = ep.wizardSave || ep.save;
        wizardTrace('T3 wizard-save start');
        return req(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ cycle: p, reviewer_assignments: [], wizard_complete: 0 })
        }).then(function (d) {
            wizardTrace('T4 wizard-save response');
            state.selected = d.cycle || d;
            if (state.selected && state.selected.id) els.form.elements.id.value = state.selected.id;
            if (d.reviewer_candidates) state.reviewerCandidates = d.reviewer_candidates;
            wizardTrace('T5 prepareReviewerStep data ready', {
                rows: ((state.selected && state.selected.reviewer_preview) || []).length
            });
            return state.selected;
        });
    }

    function openDrawer(c) {
        els.form.reset();
        renderConfigurationOptions();
        els.form.elements.id.value = c ? c.id : 0;
        els.title.textContent = c ? 'Edit Cycle' : 'Create Cycle';
        ['cycle_name', 'cycle_code', 'cycle_type', 'review_period_start', 'review_period_end', 'self_review_start', 'self_review_due', 'manager_review_start', 'manager_review_due', 'calibration_due', 'result_publish_date'].forEach(function (k) {
            if (els.form.elements[k]) els.form.elements[k].value = c && c[k] ? c[k] : '';
        });
        els.form.elements.template_id.value = c && c.template_id ? c.template_id : 0;
        if (els.form.elements.rating_scale_id) els.form.elements.rating_scale_id.value = c && c.rating_scale_id ? c.rating_scale_id : 0;
        if (els.form.elements.weight_profile_id) els.form.elements.weight_profile_id.value = c && c.weight_profile_id ? c.weight_profile_id : 0;
        if (els.form.elements.attendance_weight_pct) els.form.elements.attendance_weight_pct.value = c && c.attendance_weight_pct != null ? c.attendance_weight_pct : 10;
        page.querySelectorAll('[data-scope-key]').forEach(function (i) { i.checked = false; });
        var sc = c && c.assignment_scope ? c.assignment_scope : {};
        Object.keys(sc).forEach(function (k) {
            (sc[k] || []).forEach(function (v) {
                var input = page.querySelector('[data-scope-key="' + k + '"][value="' + String(v).replace(/"/g, '\\"') + '"]');
                if (input) input.checked = true;
            });
        });
        setScopeMode(Object.keys(sc).some(function (k) { return (sc[k] || []).length > 0; }) ? 'selected' : 'all');
        updateScopeCounts();
        renderScoringPreview();
        renderEligibilityPreview();
        els.drawer.hidden = false;
        setWizardStep(1);
        requestAnimationFrame(function () { els.drawer.classList.add('open'); });
        icons();
    }
    function closeDrawer() {
        els.drawer.classList.remove('open');
        setTimeout(function () { els.drawer.hidden = true; }, 220);
    }
    function payload() {
        var fd = new FormData(els.form), p = {};
        fd.forEach(function (v, k) { p[k] = String(v || '').trim(); });
        p.id = parseInt(p.id || '0', 10) || 0;
        p.template_id = parseInt(p.template_id || '0', 10) || 0;
        p.rating_scale_id = parseInt(p.rating_scale_id || '0', 10) || 0;
        p.weight_profile_id = parseInt(p.weight_profile_id || '0', 10) || 0;
        p.attendance_weight_pct = parseFloat(p.attendance_weight_pct || '0') || 0;
        p.reviewer_mode = 'manual';
        p.assignment_scope = { branch_ids: [], department_ids: [], designation_ids: [], employee_types: [] };
        if (state.scopeMode === 'selected') {
            page.querySelectorAll('[data-scope-key]:checked').forEach(function (i) {
                var k = i.getAttribute('data-scope-key');
                p.assignment_scope[k].push(i.value);
            });
        }
        return p;
    }
    function save() {
        if (state.busy) return;
        setBusy(true);
        var cyclePayload = payload();
        var reviewerAssignments = collectWizardReviewers();
        var reviewerTotal = (state.selected && state.selected.reviewer_preview || []).length;
        if (reviewerTotal > 0 && reviewerAssignments.length !== reviewerTotal) { setBusy(false); toast('Assign a reviewer to every eligible employee before creating the cycle.', true); return; }
        req(ep.wizardSave || ep.save, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({cycle:cyclePayload,reviewer_assignments:reviewerAssignments,wizard_complete:1}) })
            .then(function (d) {
                state.selected = d.cycle || d || null;
                toast('Cycle setup and reviewer mappings saved. Review the selected cycle, then Publish & Launch when ready.');
                closeDrawer();
                load();
            })
            .catch(function (e) { toast(e.message, true); })
            .then(function () { setBusy(false); });
    }
    function saveReviewer(employeeId) {
        if (!state.selected || !state.selected.id || state.busy) return;
        var sel = page.querySelector('[data-ac-reviewer-select][data-employee-id="' + String(employeeId).replace(/"/g, '\\"') + '"]');
        if (!sel) return;
        var reviewerId = parseInt(sel.value || '0', 10) || 0;
        if (reviewerId <= 0) { toast('Select a reviewer first.', true); return; }
        setBusy(true);
        req(ep.reviewerSave, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                cycle_id: state.selected.id,
                employee_user_id: parseInt(employeeId, 10) || 0,
                reviewer_user_id: reviewerId,
                reason: 'Cycle reviewer preview override'
            })
        }).then(function (d) {
            state.selected = d.cycle || null;
            toast('Reviewer mapping saved.');
            renderPreview();
            icons();
        }).catch(function (e) { toast(e.message, true); })
            .then(function () { setBusy(false); });
    }

    function closeModal() {
        state.modal = null;
        els.modal.hidden = true;
        els.modalBody.innerHTML = '';
    }
    function openModal(cfg) {
        state.modal = cfg;
        els.modalTitle.textContent = cfg.title || 'Confirm';
        els.modalSub.textContent = cfg.subtitle || '';
        els.modalBody.innerHTML = cfg.bodyHtml || '';
        els.modalConfirm.textContent = cfg.confirmLabel || 'Confirm';
        els.modalConfirm.className = 'erp-btn ' + (cfg.danger ? 'danger' : 'primary');
        els.modal.hidden = false;
        icons();
    }

    function runLifecycle(op, id, extra) {
        var url = ep[op];
        if (!url) { toast('Lifecycle endpoint missing.', true); return; }
        if (state.busy) return;
        var body = Object.assign({ cycle_id: id, id: id }, extra || {});
        setBusy(true);
        req(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
            .then(function (d) {
                state.selected = d.cycle || (d.forced ? (d.cycle || state.selected) : state.selected);
                if (d.cycle) state.selected = d.cycle;
                toast(op === 'forceClose' ? 'Cycle force-closed.' : ('Cycle ' + op + ' completed.'));
                closeModal();
                load();
            })
            .catch(function (e) { toast(e.message, true); })
            .then(function () { setBusy(false); });
    }

    function confirmLifecycle(op, id) {
        var c = state.selected && String(state.selected.id) === String(id) ? state.selected : null;
        var incomplete = c ? incompleteCount(c) : 0;
        var health = c ? (c.assignment_health || {}) : {};

        if (op === 'publish') {
            openModal({
                title: n(c && c.assignment_count) > 0 ? 'Sync cycle assignments' : 'Publish & launch cycle',
                subtitle: n(c && c.assignment_count) > 0 ? 'Refresh assignments and reviewer mappings for this live cycle.' : 'This is the launch point for employees and reviewers.',
                confirmLabel: n(c && c.assignment_count) > 0 ? 'Sync Assignments' : 'Publish & Launch',
                bodyHtml:
                    '<div class="ac-detail-grid">' +
                    '<div class="ac-detail-card"><span>Eligible</span><strong>' + esc(health.eligible_total || 0) + '</strong></div>' +
                    '<div class="ac-detail-card"><span>Template</span><strong>' + esc((c && c.template_name) || 'Not selected') + '</strong></div>' +
                    '<div class="ac-detail-card"><span>Missing reviewers</span><strong>' + esc(health.missing_reviewer_total || 0) + '</strong></div>' +
                    '<div class="ac-detail-card"><span>Assigned</span><strong>' + esc((c && c.assignment_count) || 0) + '</strong></div>' +
                    '</div>' +
                    '<div class="ac-chip-row">' + scopeChips(c && c.assignment_scope) + '</div>' +
                    (n(health.missing_reviewer_total) > 0 ? '<div class="ac-modal-warn">Missing reviewers detected. Publish only if settings allow optional reviewers.</div>' : '') +
                    '<div class="ac-inline-status"><i data-lucide="rocket"></i><span><strong>Publish &amp; Launch</strong> freezes the cycle configuration snapshot, prepares eligible employee assignments, and applies the confirmed reviewer mappings. This action does not publish final appraisal results.</span></div>',
                onConfirm: function () { runLifecycle('publish', id, { cycle_id: id }); }
            });
            return;
        }

        if (op === 'close') {
            openModal({
                title: 'Close cycle',
                subtitle: 'Normal close requires a complete workflow.',
                confirmLabel: 'Close cycle',
                bodyHtml:
                    '<div class="ac-detail-grid">' +
                    '<div class="ac-detail-card"><span>Assignments</span><strong>' + esc((c && c.assignment_count) || 0) + '</strong></div>' +
                    '<div class="ac-detail-card"><span>Incomplete</span><strong>' + esc(incomplete) + '</strong></div>' +
                    '</div>' +
                    (incomplete > 0
                        ? '<div class="ac-modal-warn">This cycle still has incomplete assignments. Normal close will be rejected by the server. Use Force Close only if you have appraisals.cycles.force_close.</div>'
                        : '<p class="ac-help">All assignments appear complete. Close will lock the cycle.</p>'),
                onConfirm: function () {
                    // Normal close: backend validates completion; no client bypass flag.
                    runLifecycle('close', id, {});
                }
            });
            return;
        }

        if (op === 'forceClose') {
            if (!canForceClose || !ep.forceClose) {
                toast('Force Close requires appraisals.cycles.force_close.', true);
                return;
            }
            openModal({
                title: 'Force close cycle',
                subtitle: 'Privileged action — incomplete workflow will be audited.',
                confirmLabel: 'Force close',
                danger: true,
                bodyHtml:
                    '<div class="ac-modal-warn">Force close does not mark incomplete assignments as successfully completed. A reason and acknowledgement are required.</div>' +
                    '<div class="ac-detail-grid">' +
                    '<div class="ac-detail-card"><span>Incomplete assignments</span><strong>' + esc(incomplete) + '</strong></div>' +
                    '<div class="ac-detail-card"><span>Missing reviewers</span><strong>' + esc(health.missing_reviewer_total || 0) + '</strong></div>' +
                    '</div>' +
                    '<div class="erp-field"><label>Reason (required)</label><textarea class="erp-input" data-ac-modal-reason placeholder="Explain why this cycle must close with incomplete work…"></textarea></div>' +
                    '<label class="ac-check"><input type="checkbox" data-ac-modal-ack><span>I acknowledge incomplete workflow will remain incomplete.</span></label>',
                onConfirm: function () {
                    var reason = (els.modalBody.querySelector('[data-ac-modal-reason]') || {}).value || '';
                    var ack = !!(els.modalBody.querySelector('[data-ac-modal-ack]') || {}).checked;
                    if (String(reason).trim().length < 8) { toast('Force-close reason requires at least 8 characters.', true); return; }
                    if (!ack) { toast('Acknowledge incomplete workflow to continue.', true); return; }
                    runLifecycle('forceClose', id, {
                        reason: String(reason).trim(),
                        acknowledge_incomplete_workflow: 1
                    });
                }
            });
            return;
        }

        if (op === 'reopen') {
            openModal({
                title: 'Reopen cycle',
                subtitle: 'Cycle will reopen toward a published workflow state.',
                confirmLabel: 'Reopen cycle',
                bodyHtml:
                    '<p class="ac-help">Reopening returns a closed cycle to an active published stage so work can continue.</p>' +
                    '<div class="erp-field"><label>Reason (required)</label><textarea class="erp-input" data-ac-modal-reason placeholder="Why is this cycle being reopened?"></textarea></div>',
                onConfirm: function () {
                    var reason = (els.modalBody.querySelector('[data-ac-modal-reason]') || {}).value || '';
                    if (String(reason).trim().length < 8) { toast('Reopen reason requires at least 8 characters.', true); return; }
                    runLifecycle('reopen', id, { reason: String(reason).trim() });
                }
            });
            return;
        }

        if (op === 'cancel') {
            openModal({
                title: 'Cancel cycle',
                subtitle: 'Destructive — submitted reviews are preserved.',
                confirmLabel: 'Cancel cycle',
                danger: true,
                bodyHtml:
                    '<div class="ac-modal-warn">Cancelling stops further workflow on this cycle. Submitted reviews remain stored.</div>' +
                    '<div class="erp-field"><label>Reason (required)</label><textarea class="erp-input" data-ac-modal-reason placeholder="Cancel reason…"></textarea></div>',
                onConfirm: function () {
                    var reason = (els.modalBody.querySelector('[data-ac-modal-reason]') || {}).value || '';
                    if (String(reason).trim().length < 5) { toast('Cancel reason requires at least 5 characters.', true); return; }
                    runLifecycle('cancel', id, { reason: String(reason).trim() });
                }
            });
            return;
        }

        if (op === 'archive') {
            openModal({
                title: 'Archive cycle',
                subtitle: 'For completed or cancelled historical cycles.',
                confirmLabel: 'Archive',
                bodyHtml: '<p class="ac-help">Archive moves the cycle into historical read-only storage. Use after close or cancel when the cycle should leave the active list.</p>',
                onConfirm: function () { runLifecycle('archive', id, {}); }
            });
            return;
        }
    }

    function reopenAssignment(assignmentId, employeeName, statusLabel) {
        if (!ep.assignmentReopen) { toast('Reopen endpoint missing.', true); return; }
        openModal({
            title: 'Reopen assignment',
            subtitle: employeeName || ('Assignment #' + assignmentId),
            confirmLabel: 'Reopen assignment',
            bodyHtml:
                '<div class="ac-detail-grid">' +
                '<div class="ac-detail-card"><span>Employee</span><strong>' + esc(employeeName || 'Employee') + '</strong></div>' +
                '<div class="ac-detail-card"><span>Current stage</span><strong>' + esc(statusLabel || '—') + '</strong></div>' +
                '</div>' +
                '<div class="ac-modal-warn">Reopening creates a new workflow revision. Previous answers are preserved. Completed downstream actions are not reversed automatically.</div>' +
                '<div class="erp-field"><label>Reason (required)</label><textarea class="erp-input" data-ac-modal-reason placeholder="Why reopen this assignment?"></textarea></div>' +
                (canReopenAfterCompleted
                    ? '<label class="ac-check"><input type="checkbox" data-ac-modal-ack-completed><span>Acknowledge completed downstream actions (if any) will be preserved.</span></label>'
                    : '<p class="ac-help">If completed downstream actions exist, reopen requires appraisals.assignments.reopen_after_completed_action.</p>'),
            onConfirm: function () {
                var reason = (els.modalBody.querySelector('[data-ac-modal-reason]') || {}).value || '';
                if (String(reason).trim().length < 8) { toast('Reason required (min 8 characters).', true); return; }
                var body = {
                    assignment_id: assignmentId,
                    id: assignmentId,
                    reason: String(reason).trim()
                };
                var ack = els.modalBody.querySelector('[data-ac-modal-ack-completed]');
                if (ack && ack.checked) body.acknowledge_completed_actions = 1;
                if (state.busy) return;
                setBusy(true);
                req(ep.assignmentReopen, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
                    .then(function (d) {
                        var warnings = (d && d.warnings) || [];
                        toast(warnings.length ? ('Assignment reopened. ' + warnings.join(' ')) : 'Assignment reopened.');
                        closeModal();
                        if (state.selected) select(state.selected.id);
                        else load();
                    })
                    .catch(function (e) { toast(e.message, true); })
                    .then(function () { setBusy(false); });
            }
        });
    }

    function publish(id) { confirmLifecycle('publish', id); }

    page.addEventListener('click', function (e) {
        var b = e.target.closest('[data-ac-cycle]');
        if (b) { select(b.getAttribute('data-ac-cycle')); return; }
        var ed = e.target.closest('[data-ac-edit]');
        if (ed) { openDrawer(state.selected); return; }
        var pub = e.target.closest('[data-ac-publish]');
        if (pub) { publish(pub.getAttribute('data-ac-publish')); return; }
        var lop = e.target.closest('[data-ac-cycle-op]');
        if (lop) { confirmLifecycle(lop.getAttribute('data-ac-cycle-op'), lop.getAttribute('data-ac-cycle-id')); return; }
        var aro = e.target.closest('[data-ac-assignment-reopen]');
        if (aro) {
            reopenAssignment(
                aro.getAttribute('data-ac-assignment-reopen'),
                aro.getAttribute('data-ac-employee-name'),
                aro.getAttribute('data-ac-assignment-status')
            );
            return;
        }
        var rev = e.target.closest('[data-ac-reviewer-save]');
        if (rev) { saveReviewer(rev.getAttribute('data-employee-id')); return; }
        var jump=e.target.closest('[data-ac-wizard-jump]');
        if (jump) { var target=parseInt(jump.getAttribute('data-ac-wizard-jump')||'1',10); if (target<=state.wizardStep) setWizardStep(target); return; }
        if (e.target.closest('[data-ac-wizard-back]')) { setWizardStep(state.wizardStep-1); return; }
        if (e.target.closest('[data-ac-wizard-next]')) {
            if (state.wizardStep===1) { if (!els.form.elements.cycle_name.value.trim()) { toast('Cycle name is required.',true); return; } if (!els.form.elements.review_period_start.value || !els.form.elements.review_period_end.value) { toast('Review period start and end are required.',true); return; } if (els.form.elements.review_period_end.value < els.form.elements.review_period_start.value) { toast('Review period end cannot be before the start date.',true); return; } if (state.scopeMode==='selected' && !hasSelectedScope()) { toast('Choose at least one branch, department, designation, or employee type for Selected Scope.',true); return; } setWizardStep(2); renderScoringPreview(); return; }
            if (state.wizardStep===2) { transitionToReviewerStep(); return; }
            if (state.wizardStep===3) { var total=(state.selected&&state.selected.reviewer_preview||[]).length; if (total>0 && collectWizardReviewers().length!==total) { toast('Assign every eligible employee before continuing.',true); return; } setWizardStep(4); return; }
        }
        if (e.target.closest('[data-ac-new]')) openDrawer(null);
        if (e.target.closest('[data-ac-close]')) closeDrawer();
        if (e.target.closest('[data-ac-save]')) save();
        if (e.target.closest('[data-ac-reload]')) load();
        if (e.target.closest('[data-ac-clear]')) {
            state.filters = { q: '', status: 'all', cycle_type: 'all' };
            page.querySelector('[data-ac-filter-form]').reset();
            load();
        }
        if (e.target.closest('[data-ac-modal-cancel]')) closeModal();
        if (e.target.closest('[data-ac-modal-confirm]') && state.modal && typeof state.modal.onConfirm === 'function') {
            state.modal.onConfirm();
        }
        var scopeModeBtn = e.target.closest('[data-ac-scope-mode]');
        if (scopeModeBtn) { setScopeMode(scopeModeBtn.getAttribute('data-ac-scope-mode')); return; }
        var allBtn = e.target.closest('[data-scope-all]');
        if (allBtn) {
            var key = allBtn.getAttribute('data-scope-all');
            page.querySelectorAll('[data-scope-key="' + key + '"]').forEach(function (i) {
                if (!i.closest('.ac-check.is-hidden')) i.checked = true;
            });
            updateScopeCounts();
        }
    });

    page.addEventListener('input', function (e) {
        if (e.target.matches('[data-scope-filter]')) {
            var key = e.target.getAttribute('data-scope-filter');
            var q = String(e.target.value || '').toLowerCase();
            var box = page.querySelector('[data-scope-box="' + key + '"]');
            if (!box) return;
            box.querySelectorAll('.ac-check[data-scope-label]').forEach(function (lab) {
                var hit = !q || String(lab.getAttribute('data-scope-label') || '').indexOf(q) !== -1;
                lab.classList.toggle('is-hidden', !hit);
            });
        }
        if (e.target.matches('[data-scope-key]')) { updateScopeCounts(); renderEligibilityPreview(); }
        if (e.target.matches('[name="attendance_weight_pct"]')) { renderScoringPreview(); if (state.wizardStep===4) renderWizardSummary(); }
    });

    page.addEventListener('change', function (e) {
        if (e.target.matches('[data-ac-template-select],[data-ac-rating-scale],[data-ac-weight-profile]')) { renderScoringPreview(); if (state.wizardStep===4) renderWizardSummary(); }
        if (e.target.matches('[data-scope-key]') && state.wizardStep===4) renderWizardSummary();
    });

    page.querySelector('[data-ac-filter-form]').addEventListener('input', function (e) {
        var f = e.currentTarget;
        state.filters = {
            q: f.q.value.trim(),
            status: f.status.value,
            cycle_type: f.cycle_type.value
        };
        clearTimeout(page.acTimer);
        page.acTimer = setTimeout(function () { renderList(); icons(); }, 180);
    });

    page.querySelector('[data-ac-filter-form]').addEventListener('change', function (e) {
        var f = e.currentTarget;
        state.filters = {
            q: f.q.value.trim(),
            status: f.status.value,
            cycle_type: f.cycle_type.value
        };
        renderList();
        icons();
    });

    page.addEventListener('focusin', function (e) {
        if (e.target && e.target.matches && e.target.matches('[data-ac-lazy-reviewer]')) {
            expandLazyReviewerSelect(e.target);
        }
    });
    page.addEventListener('focusout', function (e) {
        if (e.target && e.target.matches && e.target.matches('[data-ac-lazy-reviewer]')) {
            var select = e.target;
            setTimeout(function () { collapseLazyReviewerSelect(select); }, 120);
        }
    });

    // Shared with setup shell tools IIFE (bulk picker / filters).
    page._acBuildBulkReviewerOptions = buildBulkReviewerOptions;
    page._acReviewerCandidates = function () { return state.reviewerCandidates || []; };

    load();
})();
</script>
</section>
<?php endif; ?>

<style>
/* Appraisal Setup UI v2 — final visual layer */
.appraisal-setup-page .appraisal-cycles-page .ac-workspace{grid-template-columns:minmax(300px,.76fr) minmax(0,1.44fr);gap:.75rem}
.appraisal-setup-page .appraisal-templates-page .aft-workspace{grid-template-columns:minmax(300px,.76fr) minmax(0,1.44fr);gap:.75rem}
.appraisal-setup-page .appraisal-cycles-page .ac-list-card,
.appraisal-setup-page .appraisal-cycles-page .ac-preview-card,
.appraisal-setup-page .appraisal-templates-page .aft-list-card,
.appraisal-setup-page .appraisal-templates-page .aft-preview-card{min-height:34rem}
.appraisal-setup-page .appraisal-cycles-page .ac-cycle-item,
.appraisal-setup-page .appraisal-templates-page .aft-template-item{background:var(--ems-surface);border-color:var(--ems-border-light);box-shadow:none}
.appraisal-setup-page .appraisal-cycles-page .ac-cycle-item:hover,
.appraisal-setup-page .appraisal-cycles-page .ac-cycle-item.active,
.appraisal-setup-page .appraisal-templates-page .aft-template-item:hover,
.appraisal-setup-page .appraisal-templates-page .aft-template-item.active{background:var(--ems-surface-soft);border-color:var(--ems-border-control-hover);box-shadow:none}
.appraisal-setup-page .appraisal-cycles-page .ac-cycle-item.active,
.appraisal-setup-page .appraisal-templates-page .aft-template-item.active{box-shadow:inset 3px 0 0 var(--ems-blue)}
.appraisal-setup-page .appraisal-cycles-page .ac-drawer{width:min(860px,100vw)}
.appraisal-setup-page .appraisal-cycles-page .ac-wizard-steps{flex:1;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.35rem}
.appraisal-setup-page .appraisal-cycles-page .ac-wizard-step{justify-content:flex-start;min-height:2.55rem;border-color:var(--ems-border-light);background:var(--ems-surface)}
.appraisal-setup-page .appraisal-cycles-page .ac-wizard-step span{width:1.35rem;height:1.35rem;border-radius:5px;display:grid;place-items:center;background:var(--ems-surface-soft);color:inherit;font-size:.67rem}
.appraisal-setup-page .appraisal-cycles-page .ac-wizard-step.is-active{background:var(--ems-blue-soft);border-color:var(--ems-blue)}
.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-toolbar{display:grid;grid-template-columns:minmax(190px,1.25fr) minmax(145px,.7fr) minmax(210px,1fr) auto;gap:.5rem;padding:.65rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}
.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-search{position:relative;display:block}
.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-search>svg{position:absolute;left:.7rem;top:50%;transform:translateY(-50%);color:var(--ems-muted);z-index:1}
.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-search .erp-input{padding-left:2rem}
.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-person{display:grid;grid-template-columns:auto 1fr;align-items:center;gap:.55rem;cursor:pointer}
.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-person>span{display:block}
.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-row.is-filtered{display:none}
.appraisal-setup-page .appraisal-cycles-page .ac-readiness{grid-column:1/-1;display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem;padding:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface)}
.appraisal-setup-page .appraisal-cycles-page .ac-readiness.is-ready{border-color:var(--ems-green);background:var(--ems-green-soft)}
.appraisal-setup-page .appraisal-cycles-page .ac-readiness.is-warning{border-color:var(--ems-orange);background:var(--ems-orange-soft)}
.appraisal-setup-page .appraisal-cycles-page .ac-readiness strong{font-size:.8rem;color:var(--ems-text-deep)}
.appraisal-setup-page .appraisal-cycles-page .ac-readiness p{margin:.18rem 0 0;color:var(--ems-muted);font-size:.72rem;line-height:1.45}
.appraisal-setup-page .appraisal-cycles-page .ac-summary-weights{grid-column:1/-1;display:flex;gap:.35rem;flex-wrap:wrap}
.appraisal-setup-page .appraisal-cycles-page .ac-wizard-summary{display:block}
.appraisal-setup-page .appraisal-cycles-page .ac-wizard-summary-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem;margin-top:.65rem}
.appraisal-setup-page .appraisal-settings-v2-page .asv-layout{grid-template-columns:220px minmax(0,1fr);gap:.75rem;align-items:start}
.appraisal-setup-page .appraisal-settings-v2-page .asv-side-nav{position:sticky;top:calc(var(--ems-navbar-h) + 1rem);display:grid;gap:.25rem;padding:.5rem;overflow:visible}
.appraisal-setup-page .appraisal-settings-v2-page .asv-side-nav a{width:100%;justify-content:flex-start}
.appraisal-setup-page .appraisal-settings-v2-page .asv-side-nav a.is-active{color:var(--ems-text-deep);background:var(--ems-surface-soft);box-shadow:inset 3px 0 0 var(--ems-blue)}
.appraisal-setup-page .appraisal-settings-v2-page .asv-card[data-asu-settings-panel][hidden]{display:none!important}
.appraisal-setup-page .appraisal-settings-v2-page .asv-stack{gap:.75rem}
.appraisal-setup-page .appraisal-settings-v2-page .asv-toggle{background:var(--ems-surface);border-color:var(--ems-border-light)}
.appraisal-setup-page .appraisal-templates-page .aft-rules-strip{box-shadow:none}
@media(max-width:1100px){.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-toolbar{grid-template-columns:1fr 1fr}.appraisal-setup-page .appraisal-settings-v2-page .asv-layout{grid-template-columns:1fr}.appraisal-setup-page .appraisal-settings-v2-page .asv-side-nav{position:static;display:flex;overflow-x:auto}.appraisal-setup-page .appraisal-settings-v2-page .asv-side-nav a{width:auto;flex:0 0 auto}}
@media(max-width:980px){.appraisal-setup-page .appraisal-cycles-page .ac-workspace,.appraisal-setup-page .appraisal-templates-page .aft-workspace{grid-template-columns:1fr}.appraisal-setup-page .appraisal-cycles-page .ac-list-card,.appraisal-setup-page .appraisal-cycles-page .ac-preview-card,.appraisal-setup-page .appraisal-templates-page .aft-list-card,.appraisal-setup-page .appraisal-templates-page .aft-preview-card{min-height:25rem}}
@media(max-width:700px){.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-toolbar,.appraisal-setup-page .appraisal-cycles-page .ac-wizard-summary-grid{grid-template-columns:1fr}.appraisal-setup-page .appraisal-cycles-page .ac-wizard-steps{grid-template-columns:1fr 1fr}.appraisal-setup-page .appraisal-cycles-page .ac-reviewer-row{grid-template-columns:1fr}.appraisal-setup-page .appraisal-cycles-page .ac-readiness{flex-direction:column}}
</style>
<script>
(function initAppraisalSetupShell(){
    var bootScript=document.currentScript;
    var root=bootScript&&bootScript.closest('[data-asu-page]');
    if(!root){console.error('[Appraisals] Setup shell could not resolve [data-asu-page].');return;}
    if(root.__asuShellBound)return;
    root.__asuShellBound=true;
    function icons(){if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();}
    function triggerAsuAction(action){
        if(action==='aft-new-template'){
            var aftPage=root.querySelector('[data-aft-page]');
            if(aftPage&&typeof aftPage.__aftOpenNewTemplate==='function'){
                aftPage.__aftOpenNewTemplate();
                return true;
            }
            if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.showToast==='function'){
                window.HRMS_ADMIN.showToast('Template builder is not ready yet. Wait for Templates to finish loading, then try again.','warning');
            }else{
                window.alert('Template builder is not ready yet. Wait for Templates to finish loading, then try again.');
            }
            return true;
        }
        return false;
    }
    root.addEventListener('click',function(e){
        var actionBtn=e.target.closest('[data-asu-action]');
        if(actionBtn){e.preventDefault();if(triggerAsuAction(actionBtn.getAttribute('data-asu-action')))return;}
        var proxy=e.target.closest('[data-asu-proxy]');
        if(proxy){e.preventDefault();var target=root.querySelector(proxy.getAttribute('data-asu-proxy'));if(target&&!target.disabled)target.click();return;}
        var nav=e.target.closest('.asv-side-nav a[href^="#asv-"]');
        if(nav){e.preventDefault();activateSettings(nav.getAttribute('href').slice(1));return;}
        var apply=e.target.closest('[data-ac-reviewer-apply]');
        if(apply){e.preventDefault();applyReviewerToVisible();return;}
        var statusTab=e.target.closest('[data-ac-reviewer-status]');
        if(statusTab){e.preventDefault();root.querySelectorAll('[data-ac-reviewer-status]').forEach(function(b){b.classList.toggle('is-active',b===statusTab);});filterReviewerRows();return;}
    });
    function activateSettings(id){
        var page=root.querySelector('[data-appraisal-settings-page]');if(!page)return;
        page.querySelectorAll('.asv-side-nav a[href^="#asv-"]').forEach(function(a){a.classList.toggle('is-active',a.getAttribute('href')==='#'+id);});
        page.querySelectorAll('.asv-stack>.asv-card[id^="asv-"]').forEach(function(card){card.setAttribute('data-asu-settings-panel','1');card.hidden=card.id!==id;});
        icons();
    }
    function populateReviewerTools(){
        var page=root.querySelector('[data-ac-page]');if(!page)return;
        var rows=[].slice.call(page.querySelectorAll('[data-ac-reviewer-row]'));
        var dept=page.querySelector('[data-ac-reviewer-department]');
        var bulk=page.querySelector('[data-ac-reviewer-bulk]');
        if(dept){var current=dept.value||'all';var names={};rows.forEach(function(r){var d=r.getAttribute('data-department')||'';if(d)names[d]=true;});dept.innerHTML='<option value="all">All departments</option>'+Object.keys(names).sort().map(function(d){return '<option value="'+escapeAttr(d)+'">'+escapeText(title(d))+'</option>';}).join('');dept.value=names[current]?current:'all';}
        // Defer bulk candidate expansion so Step 3 shell can paint first.
        if(bulk){
            var val=bulk.value||'0';
            var builder=page._acBuildBulkReviewerOptions;
            setTimeout(function(){
                if(!bulk.isConnected)return;
                if(typeof builder==='function'){bulk.innerHTML=builder(val);}
                else{bulk.innerHTML='<option value="0">Choose reviewer for visible employees</option>';}
                bulk.value=[].slice.call(bulk.options).some(function(o){return o.value===val;})?val:'0';
            },0);
        }
        filterReviewerRows();updateReviewerCount();
    }
    function applyReviewerToVisible(){
        var page=root.querySelector('[data-ac-page]');if(!page)return;
        var bulk=page.querySelector('[data-ac-reviewer-bulk]');var value=bulk?bulk.value:'0';
        if(!value||value==='0'){if(window.HRMS_ADMIN&&window.HRMS_ADMIN.showToast)window.HRMS_ADMIN.showToast('Choose a reviewer first.','warning');return;}
        var label=(bulk.options[bulk.selectedIndex]&&bulk.options[bulk.selectedIndex].text)||('User #'+value);
        page.querySelectorAll('[data-ac-reviewer-row]:not(.is-filtered)').forEach(function(row){
            var pick=row.querySelector('[data-ac-reviewer-pick]');
            var select=row.querySelector('[data-ac-wizard-reviewer-select]');
            if((!pick||pick.checked)&&select){
                select.innerHTML='<option value="0">Select reviewer</option><option value="'+escapeAttr(value)+'" selected>'+escapeText(label)+'</option>';
                select.removeAttribute('data-expanded');
                select.value=value;
            }
        });
        updateReviewerCount();
    }
    function filterReviewerRows(){
        var page=root.querySelector('[data-ac-page]');if(!page)return;
        var q=String((page.querySelector('[data-ac-reviewer-search]')||{}).value||'').trim().toLowerCase();
        var dept=String((page.querySelector('[data-ac-reviewer-department]')||{}).value||'all').toLowerCase();
        var activeStatusBtn=page.querySelector('[data-ac-reviewer-status].is-active');
        var activeStatus=activeStatusBtn?(activeStatusBtn.getAttribute('data-ac-reviewer-status')||'all'):'all';
        page.querySelectorAll('[data-ac-reviewer-row]').forEach(function(row){var hay=[row.getAttribute('data-employee-name')||'',row.getAttribute('data-employee-code')||'',row.getAttribute('data-department')||''].join(' ');var hitQ=!q||hay.indexOf(q)!==-1;var hitD=dept==='all'||(row.getAttribute('data-department')||'')===dept;var rowStatus=row.getAttribute('data-reviewer-status')||'missing';var hitS=activeStatus==='all'||rowStatus===activeStatus;row.classList.toggle('is-filtered',!(hitQ&&hitD&&hitS));});
    }
    function updateReviewerCount(){
        var page=root.querySelector('[data-ac-page]');if(!page)return;
        var selects=[].slice.call(page.querySelectorAll('[data-ac-wizard-reviewer-select]'));
        var counts={all:selects.length,ready:0,missing:0,override:0,conflict:0};
        selects.forEach(function(select){
            var row=select.closest('[data-ac-reviewer-row]'),status=row?row.querySelector('.erp-chip'):null,chosen=parseInt(select.value||'0',10)>0;
            var employeeId=parseInt(select.getAttribute('data-employee-id')||'0',10)||0;var reviewerId=parseInt(select.value||'0',10)||0;var initialReviewer=row?parseInt(row.getAttribute('data-initial-reviewer-id')||'0',10)||0:0;var originalStatus=row?(row.getAttribute('data-original-status-key')||''):'';var invalidSelf=chosen&&employeeId===reviewerId;var invalidInactive=chosen&&originalStatus==='inactive_reviewer'&&reviewerId===initialReviewer;var isConflict=invalidSelf||invalidInactive;var isOverride=row&&row.getAttribute('data-is-override')==='1';
            var key=isConflict?'conflict':(isOverride&&chosen?'override':(chosen?'ready':'missing'));
            if(row)row.setAttribute('data-reviewer-status',key);counts[key]++;
            if(status){status.textContent=isConflict?(invalidSelf?'Employee cannot review themselves':'Reviewer is inactive'):(chosen?(isOverride?'Override selected':'Reviewer selected'):'Needs reviewer');status.classList.toggle('green',chosen&&!isConflict);status.classList.toggle('orange',!chosen||isConflict);}
            if(row)row.classList.toggle('warning',!chosen||isConflict);
        });
        var mapped=selects.filter(function(s){return parseInt(s.value||'0',10)>0;}).length,chipEl=page.querySelector('[data-ac-wizard-reviewer-count]');
        if(chipEl){chipEl.textContent=mapped+' of '+selects.length+' mapped';chipEl.classList.toggle('green',selects.length>0&&mapped===selects.length);chipEl.classList.toggle('orange',mapped!==selects.length);}
        Object.keys(counts).forEach(function(key){var node=page.querySelector('[data-ac-reviewer-status-count="'+key+'"]');if(node)node.textContent=counts[key];});
        filterReviewerRows();
    }

    function title(v){return String(v||'').replace(/\b\w/g,function(c){return c.toUpperCase();});}
    function escapeText(v){return String(v||'').replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[c];});}
    function escapeAttr(v){return escapeText(v);}
    root.addEventListener('input',function(e){if(e.target.matches('[data-ac-reviewer-search]'))filterReviewerRows();});
    root.addEventListener('change',function(e){if(e.target.matches('[data-ac-reviewer-department]'))filterReviewerRows();if(e.target.matches('[data-ac-wizard-reviewer-select]'))updateReviewerCount();});
    if(root.querySelector('[data-appraisal-settings-page]'))activateSettings('asv-eligibility');
    var reviewerBoard=root.querySelector('[data-ac-wizard-reviewers]');
    var observer=null;
    var populateScheduled=false;
    function schedulePopulateReviewerTools(){
        if(populateScheduled)return;
        populateScheduled=true;
        setTimeout(function(){populateScheduled=false;populateReviewerTools();},0);
    }
    function connectObserver(){
        if(!reviewerBoard||observer)return;
        observer=new MutationObserver(function(mutations){
            if(mutations.some(function(m){return m.target&&m.target.closest&&m.target.closest('[data-ac-wizard-reviewers]');})){
                schedulePopulateReviewerTools();
            }
        });
        observer.observe(reviewerBoard,{childList:true,subtree:false});
    }
    function disconnectObserver(){
        if(observer){observer.disconnect();observer=null;}
    }
    var cyclesPage=root.querySelector('[data-ac-page]');
    if(cyclesPage){
        cyclesPage._acDisconnectReviewerObserver=disconnectObserver;
        cyclesPage._acReconnectReviewerObserver=connectObserver;
        cyclesPage._acPopulateReviewerTools=populateReviewerTools;
    }
    connectObserver();
    setTimeout(populateReviewerTools,0);
    icons();
})();
</script>
</div>
</section>
