<?php
/**
 * Field Operations — Employee self-service workspace.
 * Modes: mywork | myclaims. CSS/JS scoped with fo-self-*.
 * Reuses existing Field Operations / Tracking / Travel APIs.
 * PHP 7.4 compatible. Does not alter manager workspaces.
 */
$access = is_array($field_operations_access ?? null) ? $field_operations_access : array();
$endpoints = is_array($field_operations_endpoints ?? null) ? $field_operations_endpoints : array();
$myAssignments = is_array($my_assignments ?? null) ? $my_assignments : array();
$myHistory = is_array($my_history_assignments ?? null) ? $my_history_assignments : array();
$workTypes = is_array($work_types ?? null) ? $work_types : array();
$pageMode = strtolower(trim((string) ($field_operations_page_mode ?? 'mywork')));
if (!in_array($pageMode, array('mywork', 'myclaims'), true)) {
    $pageMode = 'mywork';
}
$canSelfCreate = !empty($access['can_start_own_tracking']) || !empty($access['is_field_agent']);
$today = date('Y-m-d');
$boot = array(
    'mode' => $pageMode,
    'today' => $today,
    'endpoints' => $endpoints,
    'csrf' => array(
        'tokenName' => function_exists('csrf_token') ? csrf_token() : '',
        'hash' => function_exists('csrf_hash') ? csrf_hash() : '',
        'headerName' => function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN',
        'cookieName' => function_exists('csrf_cookie') ? csrf_cookie() : 'rise_csrf_cookie',
    ),
    'access' => array(
        'can_start_own_tracking' => !empty($access['can_start_own_tracking']),
        'is_field_agent' => !empty($access['is_field_agent']),
        'can_self_create' => $canSelfCreate,
        'can_manage' => !empty($access['can_manage']),
    ),
    'assignments' => $myAssignments,
    'history' => $myHistory,
    'work_types' => $workTypes,
);
?>
<link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/field-operations-v1-assignment-workspace.css'); ?>?v=20261207map2" />
<section class="erp-page fo-self-page" data-fo-self-page data-fo-self-mode="<?= esc($pageMode); ?>" data-fo-self-boot="<?= esc(json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)); ?>">
  <div class="fo-self-shell" data-fo-self-shell>
    <?= view('Hrms/partials/route-loader', ['loader_label' => 'Loading']); ?>
  </div>
  <div class="fo-self-toast" data-fo-self-toast hidden></div>
  <input type="file" data-fo-self-proof-file accept="image/*,.pdf" hidden>
</section>

<style>
.fo-self-page{--fos-border:var(--ems-border,rgba(15,23,42,.12));--fos-soft:var(--ems-surface-soft,#f8fafc);--fos-text:var(--ems-text,#0f172a);--fos-muted:var(--ems-muted,#64748b);--fos-blue:var(--ems-primary,#2563eb);--fos-radius:8px;--fos-btn-r:6px;--fos-chip-r:5px;color:var(--fos-text);font-family:inherit;overflow-x:hidden;max-width:100%}
.fo-self-page *{box-sizing:border-box}
.fo-self-shell{min-height:420px;max-width:100%;overflow-x:hidden}
.fo-self-loading{display:flex;align-items:center;gap:10px;padding:24px;color:var(--fos-muted);font-size:13px}
.fo-self-spinner{width:16px;height:16px;border:2px solid var(--fos-border);border-top-color:var(--fos-blue);border-radius:50%;animation:fos-spin .7s linear infinite}
@keyframes fos-spin{to{transform:rotate(360deg)}}
.fo-self-top{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px}
.fo-self-heading h1{margin:0;font-size:1.25rem;font-weight:650;line-height:1.25}
.fo-self-heading p{margin:4px 0 0;color:var(--fos-muted);font-size:12.5px}
.fo-self-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.fo-self-btn{display:inline-flex;align-items:center;gap:6px;min-height:34px;padding:0 12px;border:1px solid var(--fos-border);border-radius:var(--fos-btn-r);background:var(--ems-surface,#fff);color:var(--fos-text);font-size:12.5px;font-weight:600;cursor:pointer}
.fo-self-btn:hover{border-color:color-mix(in srgb,var(--fos-blue) 35%,var(--fos-border))}
.fo-self-btn.primary{background:var(--fos-blue);border-color:var(--fos-blue);color:#fff}
.fo-self-btn.danger{background:color-mix(in srgb,#dc2626 8%,#fff);border-color:color-mix(in srgb,#dc2626 30%,var(--fos-border));color:#b91c1c}
.fo-self-btn.success{background:color-mix(in srgb,#16a34a 10%,#fff);border-color:color-mix(in srgb,#16a34a 30%,var(--fos-border));color:#15803d}
.fo-self-btn:disabled{opacity:.55;cursor:not-allowed}
.fo-self-input,.fo-self-select,.fo-self-textarea{width:100%;min-height:34px;padding:6px 10px;border:1px solid var(--fos-border);border-radius:var(--fos-btn-r);background:var(--ems-surface,#fff);color:var(--fos-text);font-size:12.5px}
.fo-self-textarea{min-height:72px;resize:vertical}
.fo-self-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
.fo-self-kpi{padding:12px;border:1px solid var(--fos-border);border-radius:var(--fos-radius);background:var(--fos-soft)}
.fo-self-kpi span{display:block;color:var(--fos-muted);font-size:10.5px;font-weight:700;letter-spacing:.03em;text-transform:uppercase}
.fo-self-kpi strong{display:block;margin-top:4px;font-size:1.15rem;font-weight:700}
.fo-self-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.fo-self-tab{min-height:30px;padding:0 11px;border:1px solid transparent;border-radius:var(--fos-chip-r);background:transparent;color:var(--fos-muted);font-size:12px;font-weight:650;cursor:pointer}
.fo-self-tab.active{background:color-mix(in srgb,var(--fos-blue) 10%,#fff);border-color:color-mix(in srgb,var(--fos-blue) 25%,var(--fos-border));color:var(--fos-blue)}
.fo-self-layout{display:grid;grid-template-columns:minmax(0,1.18fr) minmax(320px,.98fr);gap:12px;align-items:stretch;min-height:520px}
.fo-self-workbench{height:520px}.fo-self-workbench .fo-self-panel{height:100%;min-height:0}.fo-self-workbench .fo-self-cards{max-height:100%}
.fo-self-panel{border:1px solid var(--fos-border);border-radius:var(--fos-radius);background:var(--ems-surface,#fff);overflow:hidden;display:flex;flex-direction:column;min-height:520px}
.fo-self-panel-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 12px;border-bottom:1px solid var(--fos-border);background:var(--fos-soft);flex:0 0 auto}
.fo-self-panel-head h2,.fo-self-panel-head h3{margin:0;font-size:12.5px;font-weight:700}
.fo-self-panel-body{padding:12px;flex:1 1 auto;overflow:auto}
.fo-self-panel-map .fo-self-map-wrap{position:relative;flex:1 1 auto;min-height:360px}
.fo-self-cards{display:grid;gap:8px;flex:1 1 auto;overflow:auto;padding:10px;min-height:360px}
.fo-self-card{display:grid;gap:8px;padding:12px;border:1px solid var(--fos-border);border-radius:var(--fos-radius);background:var(--ems-surface,#fff);cursor:pointer;text-align:left}
.fo-self-card:hover,.fo-self-card.active{border-color:color-mix(in srgb,var(--fos-blue) 40%,var(--fos-border));box-shadow:0 1px 0 rgba(15,23,42,.04)}
.fo-self-card-top{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}
.fo-self-card strong{font-size:13px;font-weight:650}
.fo-self-card small{display:block;margin-top:2px;color:var(--fos-muted);font-size:11.5px}
.fo-self-chip{display:inline-flex;align-items:center;padding:2px 7px;border-radius:var(--fos-chip-r);border:1px solid var(--fos-border);font-size:10.5px;font-weight:700;background:var(--fos-soft);color:var(--fos-text)}
.fo-self-chip.tracking_active,.fo-self-chip.in_progress{background:color-mix(in srgb,#2563eb 12%,#fff);border-color:color-mix(in srgb,#2563eb 28%,var(--fos-border));color:#1d4ed8}
.fo-self-chip.completed,.fo-self-chip.approved,.fo-self-chip.work_completed{background:color-mix(in srgb,#16a34a 12%,#fff);border-color:color-mix(in srgb,#16a34a 28%,var(--fos-border));color:#15803d}
.fo-self-chip.assigned,.fo-self-chip.accepted,.fo-self-chip.pending,.fo-self-chip.submitted{background:color-mix(in srgb,#ea580c 10%,#fff);border-color:color-mix(in srgb,#ea580c 28%,var(--fos-border));color:#c2410c}
.fo-self-chip.rejected,.fo-self-chip.cancelled{background:color-mix(in srgb,#dc2626 10%,#fff);border-color:color-mix(in srgb,#dc2626 28%,var(--fos-border));color:#b91c1c}
.fo-self-map{height:100%;min-height:360px;background:var(--fos-soft)}
.fo-self-map .leaflet-container{width:100%;height:100%;background:var(--fos-soft)}
.fo-self-page #foSelfDetailMap,.fo-self-page #foSelfDetailMap.leaflet-container{display:block;width:100%;height:420px;min-height:420px;background:var(--fos-soft)}
.fo-self-page .foaw-location-map-stage{min-height:420px;height:420px}
.fo-self-map-overlay{position:absolute;left:10px;right:10px;bottom:10px;z-index:500;padding:8px 10px;border-radius:var(--fos-btn-r);border:1px solid var(--fos-border);background:color-mix(in srgb,var(--ems-surface,#fff) 92%,transparent);color:var(--fos-muted);font-size:11.5px;font-weight:550;pointer-events:none}
.fo-self-drawer-scrim{position:fixed;inset:0;z-index:990;background:color-mix(in srgb,var(--ems-overlay,rgba(15,23,42,.28)) 72%,transparent);opacity:0;pointer-events:none;transition:opacity .18s ease}
.fo-self-drawer{position:fixed;z-index:1000;top:76px;right:0;bottom:0;width:min(520px,38vw);min-width:360px;border:1px solid var(--fos-border);border-radius:var(--fos-radius) 0 0 var(--fos-radius);background:var(--ems-surface,#fff);box-shadow:-14px 0 32px color-mix(in srgb,var(--ems-text,#0f172a) 18%,transparent);transform:translateX(105%);transition:transform .2s ease;overflow:hidden;display:flex;flex-direction:column}
.fo-self-drawer.open{transform:translateX(0)}
.fo-self-drawer.open + .fo-self-drawer-scrim{opacity:1;pointer-events:auto}
.fo-self-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:16px;border-bottom:1px solid var(--fos-border);background:var(--ems-surface,#fff)}
.fo-self-drawer-head .fo-self-heading{min-width:0}.fo-self-drawer-head .fo-self-heading h2{margin:0;font-size:16px;font-weight:650}.fo-self-drawer-head .fo-self-heading p{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fo-self-drawer-close{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;flex:0 0 auto;border:1px solid var(--fos-border);border-radius:var(--fos-btn-r);background:var(--fos-soft);color:var(--fos-text);cursor:pointer}
.fo-self-drawer-body{padding:14px;overflow:auto;display:flex;flex:1 1 auto;flex-direction:column;gap:12px}
.fo-self-drawer .fo-self-detail-actions{padding:12px;border:1px solid var(--fos-border);border-radius:var(--fos-radius);background:var(--fos-soft)}
.fo-self-history{border:1px solid var(--fos-border);border-radius:var(--fos-radius);overflow:hidden;background:var(--ems-surface,#fff)}
.fo-self-history h3{margin:0;padding:10px 12px;border-bottom:1px solid var(--fos-border);font-size:12.5px;font-weight:650;background:var(--fos-soft)}
.fo-self-history-list{display:grid;padding:2px 12px}
.fo-self-history-item{display:grid;grid-template-columns:10px minmax(0,1fr) auto;gap:9px;align-items:start;padding:9px 0;border-top:1px solid var(--fos-border);font-size:12px}
.fo-self-history-item:first-child{border-top:0}.fo-self-history-dot{width:8px;height:8px;margin-top:4px;border-radius:50%;background:var(--fos-blue)}
.fo-self-history-item strong{display:block;font-weight:600}.fo-self-history-item span{display:block;margin-top:2px;color:var(--fos-muted);font-size:11px}.fo-self-history-item time{color:var(--fos-muted);font-size:10.5px;white-space:nowrap}
.fo-self-claims-top{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:16px}.fo-self-claims-top .fo-self-actions{justify-content:flex-end}.fo-self-claims-top .fo-self-heading h1{font-size:1.45rem}.fo-self-claims-top .fo-self-heading p{font-size:13px}.fo-self-claims-top .fo-self-btn,.fo-self-claims-top .fo-self-input{min-height:38px;font-size:12.5px}
.fo-self-claim-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:18px}.fo-self-claim-kpi{min-height:98px;padding:14px;border:1px solid var(--fos-border);border-radius:var(--fos-radius);background:var(--ems-surface,#fff)}.fo-self-claim-kpi span{display:block;color:var(--fos-muted);font-size:11px;font-weight:650}.fo-self-claim-kpi strong{display:block;margin-top:9px;font-size:20px;font-weight:650;word-break:break-word}.fo-self-claim-kpi small{display:block;margin-top:5px;color:var(--fos-muted);font-size:11.5px}
.fo-self-claims-grid{display:grid;grid-template-columns:minmax(0,2.65fr) minmax(290px,.95fr);gap:14px;align-items:start}.fo-self-claim-card{border:1px solid var(--fos-border);border-radius:var(--fos-radius);background:var(--ems-surface,#fff);overflow:hidden}.fo-self-claim-card+.fo-self-claim-card{margin-top:14px}.fo-self-claim-card-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px 16px;border-bottom:1px solid var(--fos-border);background:var(--fos-soft)}.fo-self-claim-card-head h2,.fo-self-claim-card-head h3{margin:0;font-size:14px;font-weight:650}.fo-self-claim-card-head p{margin:4px 0 0;color:var(--fos-muted);font-size:12px}.fo-self-claim-card-body{padding:14px 16px}
.fo-self-table-wrap{max-width:100%;overflow:auto}.fo-self-table{width:100%;border-collapse:collapse;table-layout:fixed;min-width:0;font-size:12px}.fo-self-table th{padding:10px;border-bottom:1px solid var(--fos-border);color:var(--fos-muted);font-weight:650;text-align:left;white-space:nowrap}.fo-self-table td{padding:10px;border-bottom:1px solid var(--fos-border);vertical-align:middle;overflow:hidden;text-overflow:ellipsis}.fo-self-table tr:last-child td{border-bottom:0}.fo-self-table tr[data-fo-self-budget-open],.fo-self-table tr[data-fo-self-claim-open]{cursor:pointer}.fo-self-table tr[data-fo-self-budget-open]:hover,.fo-self-table tr[data-fo-self-claim-open]:hover{background:color-mix(in srgb,var(--fos-blue) 4%,var(--ems-surface,#fff))}.fo-self-table strong{font-weight:650}.fo-self-table small{display:block;margin-top:3px;color:var(--fos-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.fo-self-budget-table{overflow:hidden}.fo-self-budget-table td{height:56px}.fo-self-table .fo-self-destination{display:-webkit-box;overflow:hidden;-webkit-line-clamp:2;-webkit-box-orient:vertical;line-height:1.25}.fo-self-table .fo-self-table-action{min-height:30px;padding:0 8px;font-size:11px;white-space:nowrap}
.fo-self-utilization{display:grid;gap:10px}.fo-self-utilization-head{display:flex;justify-content:space-between;gap:8px;font-size:12px;font-weight:650}.fo-self-progress{height:8px;overflow:hidden;border-radius:var(--fos-chip-r);background:var(--fos-soft)}.fo-self-progress i{display:block;height:100%;border-radius:inherit;background:var(--fos-blue)}.fo-self-utilization-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:8px}.fo-self-utilization-stats div{padding-right:8px;border-right:1px solid var(--fos-border)}.fo-self-utilization-stats div:last-child{border-right:0}.fo-self-utilization-stats strong{display:block;font-size:13px;font-weight:650}.fo-self-utilization-stats span{display:block;margin-top:3px;color:var(--fos-muted);font-size:10.5px}
.fo-self-quick-actions{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.fo-self-quick-action{display:grid;gap:3px;min-height:72px;padding:11px;border:1px solid var(--fos-border);border-radius:var(--fos-btn-r);background:var(--ems-surface,#fff);color:var(--fos-text);text-align:left;cursor:pointer}.fo-self-quick-action strong{font-size:12px;font-weight:650}.fo-self-quick-action small{color:var(--fos-muted);font-size:10.5px}.fo-self-claim-tabs{display:flex;gap:6px;overflow:auto;padding-bottom:2px;margin-bottom:12px}.fo-self-claim-tab{min-height:32px;padding:0 10px;border:1px solid transparent;border-radius:var(--fos-btn-r);background:transparent;color:var(--fos-muted);font-size:11.5px;font-weight:650;white-space:nowrap;cursor:pointer}.fo-self-claim-tab.active{border-color:color-mix(in srgb,var(--fos-blue) 24%,var(--fos-border));background:color-mix(in srgb,var(--fos-blue) 9%,var(--ems-surface,#fff));color:var(--fos-blue)}
.fo-self-claim-summary{display:grid;gap:0;border:1px solid var(--fos-border);border-radius:var(--fos-radius);overflow:hidden}.fo-self-claim-summary div{display:flex;justify-content:space-between;gap:10px;padding:9px 11px;border-top:1px solid var(--fos-border);font-size:12px}.fo-self-claim-summary div:first-child{border-top:0}.fo-self-claim-summary span{color:var(--fos-muted)}.fo-self-claim-summary strong{font-weight:650}.fo-self-claim-summary .total{background:var(--fos-soft)}
.fo-self-timeline{display:grid;gap:0}.fo-self-timeline-item{display:grid;grid-template-columns:12px minmax(0,1fr);gap:8px;padding:8px 0;border-top:1px solid var(--fos-border);font-size:11.5px}.fo-self-timeline-item:first-child{border-top:0}.fo-self-timeline-dot{width:8px;height:8px;margin-top:3px;border-radius:50%;background:var(--fos-blue)}.fo-self-timeline-item strong{display:block;font-weight:650}.fo-self-timeline-item small{display:block;margin-top:2px;color:var(--fos-muted)}
.fo-self-claim-drawer-scrim{position:fixed;inset:0;z-index:1200;background:color-mix(in srgb,var(--ems-overlay,rgba(15,23,42,.28)) 72%,transparent)}.fo-self-claim-drawer{position:fixed;z-index:1210;top:76px;right:0;bottom:0;width:min(520px,42vw);min-width:360px;overflow:auto;border:1px solid var(--fos-border);border-radius:var(--fos-radius) 0 0 var(--fos-radius);background:var(--ems-surface,#fff);box-shadow:-14px 0 32px color-mix(in srgb,var(--ems-text,#0f172a) 18%,transparent)}.fo-self-claim-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:15px;border-bottom:1px solid var(--fos-border);position:sticky;top:0;z-index:1;background:var(--ems-surface,#fff)}.fo-self-claim-drawer-head h2{margin:0;font-size:15px;font-weight:650}.fo-self-claim-drawer-head p{margin:4px 0 0;color:var(--fos-muted);font-size:11.5px}.fo-self-claim-drawer-body{padding:14px}.fo-self-claim-drawer .fo-self-form{gap:12px}.fo-self-claim-drawer-note{padding:10px;border:1px solid var(--fos-border);border-radius:var(--fos-btn-r);background:var(--fos-soft);color:var(--fos-muted);font-size:11.5px}.fo-self-claim-doc{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 0;border-top:1px solid var(--fos-border);font-size:12px}.fo-self-claim-doc:first-child{border-top:0}.fo-self-claim-doc small{display:block;margin-top:2px;color:var(--fos-muted)}
.fo-self-budget-rail{min-width:0}.fo-self-budget-detail-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:14px}.fo-self-budget-detail-head h3{margin:0;font-size:15px;font-weight:650}.fo-self-budget-detail-head p{margin:4px 0 0;color:var(--fos-muted);font-size:12px}.fo-self-budget-detail-group+.fo-self-budget-detail-group{margin-top:14px;padding-top:14px;border-top:1px solid var(--fos-border)}.fo-self-budget-detail-group h4{margin:0 0 8px;color:var(--fos-muted);font-size:10.5px;font-weight:650;letter-spacing:.03em;text-transform:uppercase}.fo-self-budget-detail-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;padding:5px 0;font-size:12.5px}.fo-self-budget-detail-row span{color:var(--fos-muted)}.fo-self-budget-detail-row strong{font-weight:600;text-align:right;word-break:break-word}.fo-self-budget-detail-response{margin:0;color:var(--fos-text);font-size:12.5px;line-height:1.45;white-space:pre-wrap}.fo-self-budget-mobile-list{display:none}.fo-self-budget-drawer{display:none}
.fo-self-detail-actions{display:flex;flex-wrap:wrap;gap:8px}
.fo-self-empty{padding:18px 12px;color:var(--fos-muted);font-size:12.5px;text-align:center}
.fo-self-empty strong{display:block;margin-bottom:4px;color:var(--fos-text)}
.fo-self-back{border:0;background:transparent;color:var(--fos-blue);font-size:12.5px;font-weight:650;cursor:pointer;padding:0;margin-bottom:8px}
.fo-self-detail-head{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;margin-bottom:12px}
.fo-self-stepper{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:4px}
.fo-self-step{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:var(--fos-chip-r);border:1px solid var(--fos-border);font-size:11px;font-weight:650;color:var(--fos-muted);background:var(--fos-soft)}
.fo-self-step.done{color:#15803d;border-color:color-mix(in srgb,#16a34a 30%,var(--fos-border))}
.fo-self-step.current{color:var(--fos-blue);border-color:color-mix(in srgb,var(--fos-blue) 35%,var(--fos-border));background:color-mix(in srgb,var(--fos-blue) 8%,#fff)}
.fo-self-step.optional{opacity:.85}
.fo-self-kv{display:grid;gap:0;border:1px solid var(--fos-border);border-radius:var(--fos-radius);overflow:hidden}
.fo-self-kv-row{display:grid;grid-template-columns:110px minmax(0,1fr);gap:10px;padding:9px 12px;border-top:1px solid var(--fos-border);font-size:12.5px}
.fo-self-kv-row:first-child{border-top:0}
.fo-self-kv-row span{color:var(--fos-muted);font-weight:600}
.fo-self-kv-row strong{font-weight:550;word-break:break-word}
.fo-self-form{display:grid;gap:10px}
.fo-self-field{display:grid;gap:4px}
.fo-self-field > span{font-size:11px;font-weight:650;color:var(--fos-muted)}
.fo-self-toast{position:fixed;right:16px;bottom:16px;z-index:99999;max-width:360px;padding:10px 12px;border-radius:var(--fos-radius);border:1px solid var(--fos-border);background:var(--ems-surface,#fff);box-shadow:0 8px 24px rgba(15,23,42,.12);font-size:12.5px}
.fo-self-toast.error{border-color:color-mix(in srgb,#dc2626 35%,var(--fos-border));color:#b91c1c}
.fo-self-list-row{display:flex;justify-content:space-between;gap:10px;align-items:center;padding:10px 0;border-top:1px solid var(--fos-border)}
.fo-self-list-row:first-child{border-top:0}
@media (max-width:1180px){
  .fo-self-layout{grid-template-columns:minmax(0,1fr) minmax(0,1fr);min-height:0}.fo-self-workbench{height:auto}.fo-self-workbench .fo-self-panel{height:auto;min-height:420px}
  .fo-self-panel{min-height:420px}
  .fo-self-drawer{width:min(500px,48vw)}
  .fo-self-claims-grid{grid-template-columns:minmax(0,1fr)}.fo-self-claim-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media (max-width:900px){
  .fo-self-budget-rail{display:none}.fo-self-budget-table{display:none}.fo-self-budget-mobile-list{display:grid;gap:8px;padding:10px}.fo-self-budget-mobile-card{display:grid;gap:8px;padding:12px;border:1px solid var(--fos-border);border-radius:var(--fos-radius);background:var(--ems-surface,#fff);text-align:left;cursor:pointer}.fo-self-budget-mobile-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}.fo-self-budget-mobile-card strong{font-size:13px;font-weight:650}.fo-self-budget-mobile-card small{display:block;margin-top:3px;color:var(--fos-muted);font-size:11.5px}.fo-self-budget-mobile-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;font-size:11.5px}.fo-self-budget-mobile-meta span{color:var(--fos-muted)}.fo-self-budget-mobile-meta b{display:block;margin-top:2px;font-weight:600}.fo-self-budget-drawer{position:fixed;z-index:1210;top:76px;right:0;bottom:0;width:min(480px,100vw);overflow:auto;border:1px solid var(--fos-border);border-radius:var(--fos-radius) 0 0 var(--fos-radius);background:var(--ems-surface,#fff);box-shadow:-14px 0 32px color-mix(in srgb,var(--ems-text,#0f172a) 18%,transparent)}.fo-self-budget-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:15px;border-bottom:1px solid var(--fos-border);position:sticky;top:0;z-index:1;background:var(--ems-surface,#fff)}.fo-self-budget-drawer-body{padding:14px}.fo-self-budget-drawer-scrim{position:fixed;inset:0;z-index:1200;background:color-mix(in srgb,var(--ems-overlay,rgba(15,23,42,.28)) 72%,transparent)}
}
@media (max-width:820px){
  .fo-self-layout{grid-template-columns:1fr;min-height:0}
  .fo-self-panel{min-height:0}
  .fo-self-workbench .fo-self-panel{min-height:0}
  .fo-self-panel-map{order:2}
  .fo-self-panel-assign{order:1}
  .fo-self-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
  .fo-self-map,.fo-self-panel-map .fo-self-map-wrap,.fo-self-cards{min-height:220px}
  .fo-self-map{height:220px}
  .fo-self-btn{min-height:40px}
  .fo-self-page.is-mobile-detail .fo-self-workbench{display:none}
  .fo-self-page.is-mobile-detail .fo-self-mobile-detail{display:block}
  .fo-self-mobile-detail{display:none}
  .fo-self-drawer,.fo-self-drawer-scrim{display:none!important}
  .fo-self-claim-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.fo-self-utilization-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.fo-self-utilization-stats div{border-right:0;border-bottom:1px solid var(--fos-border);padding:0 0 7px}.fo-self-quick-actions{grid-template-columns:1fr}.fo-self-claim-drawer{top:0;width:100%;min-width:0;border-radius:0}.fo-self-claims-top{align-items:flex-start}
  .fo-self-budget-drawer{top:0;width:100%;border-radius:0}
}
@media (max-width:430px){.fo-self-kpis{grid-template-columns:1fr 1fr}.fo-self-kv-row{grid-template-columns:1fr}.fo-self-heading h1{font-size:1.1rem}}
@media (min-width:821px){.fo-self-mobile-detail{display:none!important}.fo-self-page.is-mobile-detail .fo-self-workbench{display:grid}}

/* Logs & Monitoring erp-* shell for My Field Work list + visit detail (single column). */
.fo-self-page.erp-page{gap:0.875rem}
.fo-self-shell{display:grid;gap:0.875rem}
.fo-self-erp-hero .erp-page-actions,.fo-self-visit-hero .erp-page-actions{align-items:flex-end}
.fo-self-date-field{min-width:9.5rem}
.fo-self-date-field span{display:block;margin-bottom:0.25rem;color:var(--ems-muted);font-size:0.6875rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase}
.fo-self-kpi-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:0.75rem;align-items:center}
.fo-self-kpi-icon{width:2.375rem;height:2.375rem;display:grid;place-items:center;border-radius:var(--ems-radius-md);background:var(--ems-primary-soft);color:var(--ems-blue)}
.fo-self-kpi-icon.amber{color:var(--ems-orange);background:var(--ems-orange-soft)}
.fo-self-kpi-icon.green{color:var(--ems-green);background:var(--ems-green-soft)}
.fo-self-kpi-icon.blue{color:var(--ems-blue);background:var(--ems-blue-soft,var(--ems-primary-soft))}
.fo-self-erp-toolbar,.fo-self-visit-toolbar{grid-template-columns:1fr;align-items:center}
.fo-self-erp-tabs{display:flex;flex-wrap:wrap;gap:0.25rem}
.fo-self-erp-workspace{gap:0.875rem;min-height:32rem;max-height:min(42rem,calc(100vh - 12rem))}
.fo-self-erp-workspace .fo-self-panel{border:1px solid var(--ems-border-card);border-radius:var(--ems-radius-md);background:var(--ems-surface);box-shadow:var(--ems-shadow-card);min-height:0}
.fo-self-erp-workspace .fo-self-panel-head{align-items:flex-start;padding:0.875rem 1rem;background:var(--ems-surface);border-bottom:1px solid var(--ems-border-light)}
.fo-self-erp-workspace .fo-self-panel-head h3{margin:0;color:var(--ems-text-deep);font-size:0.875rem;font-weight:600;display:inline-flex;align-items:center;gap:0.5rem}
.fo-self-erp-workspace .fo-self-panel-head p{margin:0.25rem 0 0;color:var(--ems-muted);font-size:0.75rem;font-weight:500;line-height:1.45}
.fo-self-page .fo-self-btn.erp-btn,.fo-self-page .erp-btn{min-height:2.5rem}
.fo-self-visit{display:grid;gap:0.875rem;min-width:0}
.fo-self-visit-hero .fo-self-back{display:inline-flex;align-items:center;gap:0.35rem;margin:0 0 0.35rem;padding:0;border:0;background:transparent;color:var(--ems-blue);font:inherit;font-size:0.75rem;font-weight:600;cursor:pointer}
.fo-self-visit-hero .fo-self-back svg{width:0.9rem;height:0.9rem}
.fo-self-fact-value{font-size:0.9375rem!important;line-height:1.35;overflow-wrap:anywhere}
.fo-self-visit-facts{grid-template-columns:repeat(3,minmax(0,1fr))}
.fo-self-visit-body{display:grid;gap:0.875rem;min-width:0}
.fo-self-visit-stack,.fo-self-visit-grid{display:grid;gap:0.875rem;min-width:0}
.fo-self-visit-grid{grid-template-columns:repeat(2,minmax(0,1fr));align-items:start}
.fo-self-visit-location{grid-template-columns:minmax(0,1.45fr) minmax(260px,0.9fr)}
.fo-self-visit-panel{min-width:0;display:grid;gap:0.875rem;padding:1rem;border:1px solid var(--ems-border-card);border-radius:var(--ems-radius-md);background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.fo-self-visit-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:0.75rem}
.fo-self-visit-panel-head h3{margin:0;color:var(--ems-text-deep);font-size:0.875rem;font-weight:600;display:inline-flex;align-items:center;gap:0.5rem}
.fo-self-visit-panel-head p{margin:0.25rem 0 0;color:var(--ems-muted);font-size:0.75rem;font-weight:500;line-height:1.45}
.fo-self-visit-panel .foaw-self-progress{height:0.5rem;background:var(--ems-surface-soft);border-radius:999px;overflow:hidden}
.fo-self-visit-panel .foaw-self-progress span{display:block;height:100%;background:var(--ems-primary)}
.fo-self-visit-panel .foaw-self-milestones{display:grid;gap:0.625rem}
.fo-self-visit-panel .foaw-self-milestones>div{display:flex;align-items:center;gap:0.5rem;color:var(--ems-muted);font-size:0.8125rem}
.fo-self-visit-panel .foaw-self-milestones .is-done{color:var(--ems-green)}
.fo-self-visit-panel .foaw-self-milestones small{margin-left:auto;color:var(--ems-blue);font-weight:600}
.fo-self-visit-panel .foaw-self-map{height:20rem;min-height:16rem;border:1px solid var(--ems-border-card);border-radius:var(--ems-radius-md);overflow:hidden}
.fo-self-visit-panel .fo-self-history{border:1px solid var(--ems-border-light);border-radius:var(--ems-radius-md);overflow:hidden}
@media (max-width:980px){.fo-self-visit-facts,.fo-self-visit-grid,.fo-self-visit-location{grid-template-columns:1fr}}
@media (max-width:820px){.fo-self-erp-workspace{max-height:none}.fo-self-visit-hero .erp-page-actions{width:100%;justify-content:stretch}.fo-self-visit-hero .erp-page-actions .erp-btn{flex:1 1 auto}}

/* Field Operations Option A — focused employee experience, theme-token only. */
.fo-self-page{--fos-surface:var(--ems-surface);--fos-ink:var(--ems-text-deep);--fos-hover:var(--ems-control-hover-bg);font-family:"Outfit",system-ui,sans-serif;}
.fo-self-top{align-items:center;margin-bottom:4px;padding:2px 0 8px;border-bottom:1px solid var(--fos-border)}
.fo-self-heading h1{font-size:clamp(20px,2vw,26px);letter-spacing:-.03em;font-weight:650;color:var(--fos-ink)}
.fo-self-heading p{font-size:13px;line-height:1.45}
.fo-self-kpi,.fo-self-panel,.fo-self-card,.fo-self-drawer,.fo-self-completion{background:var(--fos-surface);border:1px solid var(--fos-border);border-radius:8px}
.fo-self-kpis{gap:12px;margin-bottom:6px}.fo-self-kpi{position:relative;min-height:88px;padding:16px;background:var(--fos-surface)}
.fo-self-kpi span{font-size:11px;text-transform:none;letter-spacing:0;font-weight:550}.fo-self-kpi strong{font-size:25px;font-weight:650;letter-spacing:-.03em;margin-top:8px;color:var(--fos-ink)}
.fo-self-tabs{border-bottom:1px solid var(--fos-border);gap:5px;flex-wrap:nowrap;overflow-x:auto;margin-bottom:10px}
.fo-self-tab{flex:0 0 auto;padding:0 14px;min-height:39px;border:0;border-bottom:2px solid transparent;border-radius:0;background:transparent;font-weight:550}
.fo-self-tab.active{border:0;border-bottom:2px solid var(--fos-blue);border-radius:0;background:transparent;color:var(--fos-blue)}
.fo-self-workbench{grid-template-columns:minmax(0,1.2fr) minmax(320px,.95fr);gap:14px;height:min(590px,70vh);min-height:450px}
.fo-self-workbench .fo-self-panel{min-width:0;min-height:0;height:100%;border-radius:8px}
.fo-self-panel-head{background:var(--fos-surface);padding:13px 16px;min-height:50px}
.fo-self-panel-head h2{font-size:14px;font-weight:650;color:var(--fos-ink)}
.fo-self-cards{gap:10px;padding:12px;align-content:start;min-height:0}
.fo-self-card{gap:12px;padding:16px;box-shadow:none;transition:border-color .16s ease,background .16s ease}
.fo-self-card:hover,.fo-self-card.active{background:var(--fos-hover);border-color:var(--fos-blue);box-shadow:none}
.fo-self-card-top strong{display:block;font-size:14px;font-weight:650;margin-top:4px;color:var(--fos-ink)}
.fo-self-card-number{font-size:10px;letter-spacing:.07em;color:var(--fos-blue);font-weight:650}
.fo-self-card-destination,.fo-self-card-bottom,.fo-self-card-bottom>span{display:flex;align-items:center;gap:7px;min-width:0;font-size:12px;color:var(--fos-muted)}
.fo-self-card-destination svg,.fo-self-card-bottom svg{width:14px;height:14px;flex:0 0 auto}
.fo-self-card-destination span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fo-self-card-bottom{justify-content:space-between;border-top:1px solid var(--fos-border);padding-top:10px}
.fo-self-card-open{color:var(--fos-blue)!important;font-weight:600;white-space:nowrap}
.fo-self-btn{border-radius:6px;font-weight:550;min-height:38px;transition:background .15s ease,border-color .15s ease}
.fo-self-btn.primary{color:var(--ems-on-primary)}
.fo-self-btn:focus-visible,.fo-self-card:focus-visible,.fo-self-tab:focus-visible{outline:2px solid var(--fos-blue);outline-offset:2px}
.fo-self-drawer{width:min(520px,95vw);min-width:0;top:64px;border-radius:8px 0 0 8px}
.fo-self-drawer-head{padding:18px 20px}.fo-self-drawer-body{padding:18px 20px}
.fo-self-drawer.open+.fo-self-drawer-scrim{backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
.fo-self-detail-actions{display:flex;gap:9px;align-items:center;margin-bottom:10px;flex-wrap:wrap}
.fo-self-main-action{flex:1 1 180px;justify-content:center;min-height:42px;font-size:13px}
.fo-self-nav-action{min-height:42px}
.fo-self-muted-action{font-size:12px;color:var(--fos-muted)}
.fo-self-stepper{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:10px 0 16px}
.fo-self-journey-label{grid-column:1/-1;color:var(--fos-muted);font-size:10px;letter-spacing:.07em;font-weight:650}
.fo-self-step{display:flex;align-items:center;gap:8px;min-width:0;min-height:55px;padding:10px;border-radius:8px;font-size:11px;line-height:1.35;background:var(--fos-soft);white-space:normal}
.fo-self-step b{flex:0 0 22px;height:22px;display:grid;place-items:center;border-radius:6px;background:var(--fos-surface);border:1px solid var(--fos-border);font-weight:650}
.fo-self-step.current{background:var(--ems-primary-soft)}
.fo-self-step.done{color:var(--ems-success);border-color:var(--ems-success)}
.fo-self-completion{display:grid;gap:12px;padding:16px;margin-bottom:16px;background:var(--fos-soft)}
.fo-self-completion-head strong{font-size:15px;color:var(--fos-ink)}.fo-self-completion-head p{font-size:12px;color:var(--fos-muted);line-height:1.5;margin:3px 0 0}
.fo-self-completion .fo-self-textarea{min-height:96px;background:var(--fos-surface)}
.fo-self-proof-status{display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:12px;color:var(--fos-muted)}
.fo-self-proof-status .fo-self-btn{margin-left:auto}
.fo-self-completion-actions{display:flex;justify-content:flex-end;gap:8px;border-top:1px solid var(--fos-border);padding-top:12px}
.fo-self-map-overlay{background:var(--fos-surface)}
@media(max-width:1180px){.fo-self-workbench{height:auto;min-height:0}.fo-self-workbench .fo-self-panel{min-height:380px}}
@media(max-width:820px){.fo-self-workbench{grid-template-columns:1fr}.fo-self-panel-map{order:2}.fo-self-panel-assign{order:1}.fo-self-workbench .fo-self-panel{min-height:0}.fo-self-cards{max-height:420px;min-height:100px}.fo-self-panel-map .fo-self-map-wrap,.fo-self-map{min-height:220px;height:240px}.fo-self-detail-actions{position:sticky;bottom:0;z-index:3;background:var(--fos-surface);padding:10px 0;border-bottom:1px solid var(--fos-border)}.fo-self-claim-drawer{width:100%;max-width:100vw}}
@media(max-width:600px){.fo-self-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.fo-self-kpi{min-height:72px;padding:12px}.fo-self-kpi strong{font-size:21px}.fo-self-top .fo-self-actions{width:100%}.fo-self-top .fo-self-actions .fo-self-btn{flex:1}.fo-self-stepper{gap:5px}.fo-self-step{display:grid;justify-items:start;gap:4px;font-size:10px;padding:7px}.fo-self-detail-actions .fo-self-main-action{flex:1 1 100%}.fo-self-proof-status .fo-self-btn{margin-left:0;width:100%}.fo-self-completion-actions .fo-self-btn{flex:1}.fo-self-mobile-detail{padding-bottom:var(--hrms-safe-bottom, 12px)}}

.fo-self-create-grid{display:grid;grid-template-columns:minmax(290px,.92fr) minmax(0,1.08fr);gap:14px;align-items:start}
.fo-self-create-grid>.fo-self-panel{min-height:0}.fo-self-create-grid .fo-self-panel-body{overflow:visible}
.fo-self-create-map{height:min(430px,50vh);min-height:270px;border:1px solid var(--fos-border);border-radius:8px;background:var(--fos-soft);overflow:hidden}
.fo-self-map-help{margin:0 0 12px;color:var(--fos-muted);font-size:12px;line-height:1.5}
.fo-self-create-location{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px;font-size:12px;color:var(--fos-muted)}
.fo-self-coordinate-fallback{border-top:1px solid var(--fos-border);padding-top:10px;font-size:12px;color:var(--fos-muted)}.fo-self-coordinate-fallback summary{cursor:pointer}.fo-self-coordinate-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-top:12px}
@media(max-width:900px){.fo-self-create-grid{grid-template-columns:1fr}.fo-self-create-map{height:260px;min-height:260px}}
@media(max-width:600px){.fo-self-create-location .fo-self-btn{width:100%}}

.fo-gps-diag{margin:0 0 14px;border:1px solid var(--fos-border);border-radius:8px;background:var(--fos-surface);overflow:hidden}
.fo-gps-diag-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:12px 14px;border-bottom:1px solid var(--fos-border);background:var(--fos-soft)}
.fo-gps-diag-head h3{margin:0;font-size:13px;font-weight:650}
.fo-gps-diag-head p{margin:4px 0 0;color:var(--fos-muted);font-size:12px;line-height:1.4}
.fo-gps-diag-body{padding:12px 14px}
.fo-gps-diag-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 12px}
.fo-gps-diag-grid div{display:grid;gap:2px;min-width:0}
.fo-gps-diag-grid span{color:var(--fos-muted);font-size:10.5px;font-weight:650;letter-spacing:.04em;text-transform:uppercase}
.fo-gps-diag-grid strong{font-size:12.5px;font-weight:600;color:var(--fos-text);word-break:break-word}
.fo-gps-diag-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
.fo-gps-diag-chip{display:inline-flex;align-items:center;gap:6px;min-height:26px;padding:0 9px;border-radius:5px;font-size:11px;font-weight:650}
.fo-gps-diag-chip.good{background:color-mix(in srgb,#16a34a 12%,#fff);color:#15803d}
.fo-gps-diag-chip.warn{background:color-mix(in srgb,#d97706 14%,#fff);color:#b45309}
.fo-gps-diag-chip.bad{background:color-mix(in srgb,#dc2626 12%,#fff);color:#b91c1c}
.fo-gps-diag-chip.slate{background:var(--fos-soft);color:var(--fos-muted)}
@media(max-width:600px){.fo-gps-diag-grid{grid-template-columns:1fr}}

.fo-self-workbench{grid-template-columns:minmax(340px,430px) minmax(0,1fr);height:min(640px,72vh)}
.fo-self-panel-head small{color:var(--fos-muted);font-size:12px;font-weight:550}
.fo-self-map-overlay{display:none}
.fo-self-actions .fo-self-input{width:auto;min-height:38px;height:38px}
.fo-self-chip.tracking_active,.fo-self-chip.travelling,.fo-self-chip.working,.fo-self-chip.at_site,.fo-self-chip.in_progress{background:var(--ems-blue-soft);border-color:var(--ems-blue);color:var(--ems-blue)}
.fo-self-chip.completed,.fo-self-chip.approved,.fo-self-chip.work_completed{background:var(--ems-green-soft);border-color:var(--ems-green);color:var(--ems-green)}
.fo-self-chip.assigned,.fo-self-chip.accepted,.fo-self-chip.pending,.fo-self-chip.submitted,.fo-self-chip.manager_review{background:var(--ems-orange-soft);border-color:var(--ems-orange);color:var(--ems-orange)}
.fo-self-chip.rejected,.fo-self-chip.cancelled{background:var(--ems-red-soft);border-color:var(--ems-red);color:var(--ems-red)}
.fo-self-card{padding:14px 16px}
.fo-self-card-number{letter-spacing:.04em;color:var(--fos-muted);font-weight:600}
.fo-visit{display:grid;gap:14px}
.fo-visit-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:16px 18px;border:1px solid var(--fos-border);border-radius:8px;background:var(--fos-surface)}
.fo-visit-hero h1{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0;color:var(--fos-ink);font-size:clamp(1.2rem,2vw,1.45rem);font-weight:650;letter-spacing:-.02em}
.fo-visit-hero p{margin:4px 0 0;color:var(--fos-muted);font-size:13px}
.fo-visit-kicker{margin:0 0 4px;color:var(--fos-blue);font-size:11px;font-weight:650;letter-spacing:.06em;text-transform:uppercase}
.fo-self-back{display:inline-flex;align-items:center;gap:6px;margin-bottom:8px}
.fo-self-back svg{width:14px;height:14px}
.fo-visit-actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end}
.fo-visit-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(280px,.85fr);gap:14px;align-items:start}
.fo-visit-card{display:grid;gap:12px;align-content:start;padding:16px;border:1px solid var(--fos-border);border-radius:8px;background:var(--fos-surface)}
.fo-visit-card h2{margin:0;color:var(--fos-ink);font-size:14px;font-weight:650}
.fo-visit-map{height:280px;border:1px solid var(--fos-border);border-radius:8px;overflow:hidden;background:var(--fos-soft)}
.fo-visit-map .leaflet-container{width:100%;height:100%;background:var(--fos-soft)}
.fo-visit-note{margin:0;color:var(--fos-muted);font-size:12.5px;line-height:1.5}
.fo-visit-summary{margin:0;color:var(--fos-text);font-size:13px;line-height:1.5;white-space:pre-line}
@media(max-width:900px){.fo-self-workbench{grid-template-columns:1fr;height:auto}.fo-visit-hero,.fo-visit-grid{grid-template-columns:1fr}.fo-visit-hero{flex-direction:column}.fo-visit-map{height:220px}}
@media (max-width: 760px) {
  .fo-self-page { overflow-x: clip; }
  .fo-self-top,
  .fo-self-claims-top,
  .fo-self-panel-head { align-items: stretch; flex-direction: column; }
  .fo-self-top .fo-self-actions,
  .fo-self-detail-actions,
  .fo-self-completion-actions,
  .fo-self-proof-status { width: 100%; }
  .fo-self-top .fo-self-actions .fo-self-btn,
  .fo-self-detail-actions .fo-self-btn,
  .fo-self-completion-actions .fo-self-btn { flex: 1 1 auto; }
  .fo-self-workbench,
  .fo-self-create-grid,
  .fo-self-layout,
  .fo-self-claims-grid,
  .fo-self-visit-grid,
  .fo-visit-grid,
  .fo-visit-hero { grid-template-columns: 1fr; height: auto; min-height: 0; }
  .fo-self-workbench .fo-self-panel { height: auto; min-height: 0; }
  .fo-self-kpis,
  .fo-self-claim-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .fo-self-map,
  .fo-self-create-map,
  .fo-self-panel-map .fo-self-map-wrap,
  .fo-visit-map { height: 220px; min-height: 220px; }
  .fo-self-drawer,
  .fo-self-claim-drawer,
  .fo-self-budget-drawer { top: 0; width: 100%; min-width: 0; max-width: 100vw; border-radius: 0; }
  .fo-self-stepper { grid-template-columns: 1fr; }
  .fo-self-coordinate-row,
  .fo-self-budget-mobile-meta { grid-template-columns: 1fr; }
  .fo-self-actions .fo-self-input { width: 100%; }
  .fo-self-btn { min-height: 40px; }
}
.fo-self-page .foaw-location-layout{align-items:stretch}
.fo-self-page .foaw-location-map-stage{height:420px;min-height:420px}
.fo-self-page #foSelfDetailMap,
.fo-self-page #foSelfDetailMap.leaflet-container{height:420px !important;min-height:420px !important;width:100% !important}
/* Leaflet routes and pins are SVG. .erp-page svg forces every SVG to 16px, which hides them. */
.fo-self-page .leaflet-container svg,
.fo-self-page .leaflet-overlay-pane svg,
.fo-self-page .leaflet-marker-pane svg {
    width: auto !important;
    height: auto !important;
    max-width: none !important;
    max-height: none !important;
    flex: initial !important;
}
.fo-self-page .leaflet-overlay-pane path,
.fo-self-page .leaflet-interactive {
    vector-effect: none;
}
</style>
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/field-operations-employee-mobile.css')); ?>?v=20261207map2">

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= base_url('TrackingAssets/js/tracking-map.js'); ?>"></script>
<?= view('Hrms/partials/tracking-client-stable'); ?>
<script src="<?= base_url('TrackingAssets/js/tracking-proof.js'); ?>?v=20261012"></script>
<script>
(function(){
  'use strict';
  var root=document.querySelector('[data-fo-self-page]');
  if(!root||root.__foSelfReady)return;root.__foSelfReady=true;
  var boot={};try{boot=JSON.parse(root.getAttribute('data-fo-self-boot')||'{}')}catch(e){boot={}}
  var state={listMapOpen:false,visitRoute:null,visitRouteId:0,visitRouteLoading:false,visitRouteError:false,detailMap:null,mapLayerMode:'both',mapPreserveView:false,liveGps:null,liveGpsError:'',liveGpsAt:0,notesSavedAt:'',siteObservations:'',issueNotes:'',followUpNotes:'',view:'list',tab:'today',detailTab:'overview',claimsTab:'budget',claimSection:'overview',date:boot.today||'',assignments:boot.assignments||[],history:boot.history||[],selectedId:0,detail:null,showCompletion:false,completionNote:'',budgetPreview:null,myBudgets:[],budgetDetail:null,budgetRailOpen:false,claimsWs:null,claimDetail:null,claimDrawer:null,busy:false,map:null,mapMarkers:[],activeClient:null,gpsDiag:null,lastGpsError:'',_gpsUserAction:false};
  var ep=boot.endpoints||{},access=boot.access||{},shell=root.querySelector('[data-fo-self-shell]');

  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]})}
  function human(s){return String(s||'').replace(/_/g,' ').replace(/\b\w/g,function(x){return x.toUpperCase()})}
  function toast(msg,bad){var t=root.querySelector('[data-fo-self-toast]');if(!t)return;t.hidden=false;t.className='fo-self-toast'+(bad?' error':'');t.textContent=msg;clearTimeout(root.__fosToast);root.__fosToast=setTimeout(function(){t.hidden=true},3200)}
  function icons(){if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons()}
  function today(){var d=new Date(),m=d.getMonth()+1,day=d.getDate();return d.getFullYear()+'-'+(m<10?'0':'')+m+'-'+(day<10?'0':'')+day}
  function localDateOnly(){return today()}
  function mysqlNow(){var d=new Date(),p=function(n){return(n<10?'0':'')+n};return d.getFullYear()+'-'+p(d.getMonth()+1)+'-'+p(d.getDate())+' '+p(d.getHours())+':'+p(d.getMinutes())+':'+p(d.getSeconds())}
  function allRows(){var map={},out=[];(state.assignments||[]).concat(state.history||[]).forEach(function(r){var id=Number(r.id||0);if(id&&!map[id]){map[id]=1;out.push(r)}});return out}
  function byId(id){id=Number(id);return allRows().find(function(r){return Number(r.id)===id})||null}
  function statusOf(r){return String(r.status||'').toLowerCase()}
  function spanStart(r){return String(r.assignment_start_date||r.assignment_date||'').slice(0,10)}
  function spanEnd(r){return String(r.assignment_end_date||r.assignment_date||r.assignment_start_date||'').slice(0,10)}
  function coversDate(r){var a=spanStart(r),b=spanEnd(r);return !!(a&&b&&a<=state.date&&state.date<=b)}
  function isToday(r){return coversDate(r)}
  function isUpcoming(r){return spanStart(r)>state.date}
  function life(a){return (a&&a.lifecycle)||{}}
  function lifeStage(a){return String(life(a).stage||'').toLowerCase()}
  function isInProgress(r){return ['travelling','at_site','working','tracking_active'].indexOf(lifeStage(r))>=0||['tracking_active','reached'].indexOf(statusOf(r))>=0}
  function isCompleted(r){return ['work_completed','submitted','manager_review','approved','completed'].indexOf(statusOf(r))>=0}
  function isOpenVisit(r){return !isCompleted(r)&&['rejected','cancelled'].indexOf(statusOf(r))<0}
  function isVisibleToday(r){if(coversDate(r))return true;var end=spanEnd(r);return isOpenVisit(r)&&end!==''&&end<state.date}
  function filtered(){var rows=allRows();if(state.tab==='today')return rows.filter(isVisibleToday);if(state.tab==='upcoming')return rows.filter(function(r){return isUpcoming(r)&&!isCompleted(r)});if(state.tab==='in_progress')return rows.filter(isInProgress);if(state.tab==='completed')return rows.filter(isCompleted);return rows}
  function destLabel(r){return r.destination_address||r.site_name||r.client_name||'Destination not set'}
  function timeLabel(r){var a=String(r.planned_start_time||r.start_time||'').slice(0,5),b=String(r.planned_end_time||r.end_time||'').slice(0,5);if(a&&b)return a+' – '+b;if(a)return a;return human(r.assignment_date||'')}
  function readCsrfCookie(name){if(!name)return'';var v=document.cookie||'';var pair=v.split(';').map(function(x){return x.trim()}).find(function(x){return x.indexOf(name+'=')===0});return pair?decodeURIComponent(pair.slice(name.length+1)):''}
  async function req(url,opt){
    opt=opt||{};
    if(!url)throw new Error('This Field Operations action is not configured.');
    var cfg={credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}};
    if(opt.method)cfg.method=opt.method;
    if(!opt.method||String(opt.method).toUpperCase()==='GET')cfg.cache='no-store';
    if(opt.body!==undefined){
      var c=boot.csrf||{},hash=readCsrfCookie(c.cookieName)||c.hash||'',body=Object.assign({},opt.body);
      cfg.headers['Content-Type']='application/json';
      if(hash){cfg.headers[c.headerName||'X-CSRF-TOKEN']=hash;cfg.headers['X-CSRF-TOKEN']=hash;if(c.tokenName)body[c.tokenName]=hash}
      cfg.body=JSON.stringify(body);
    }
    var r=await fetch(url,cfg),t=await r.text(),j={};
    try{j=t?JSON.parse(t):{}}catch(e){throw new Error('The server did not return a valid response. HTTP '+r.status)}
    if(!r.ok||j.success===false){var err=new Error(j.message||('Request failed ('+r.status+')'));err.status=r.status;err.payload=j;throw err}
    return j.data!==undefined?j.data:j;
  }

  function isMobileLayout(){return document.documentElement.classList.contains('hrms-phone-view') || window.matchMedia('(max-width: 767px), (max-width: 980px) and (pointer: coarse)').matches}
  function render(){
    if(state.view==='detail')renderVisitPage();
    else renderList();
    icons();
  }

  function renderList(){
    var rows=filtered(),todayN=allRows().filter(isVisibleToday).length,prog=allRows().filter(isInProgress).length,done=allRows().filter(function(r){return isToday(r)&&isCompleted(r)}).length,upcoming=allRows().filter(function(r){return isUpcoming(r)&&!isCompleted(r)}).length;
    var kpis=[
      ['Today\'s Work',todayN,'Assigned for selected date','calendar-check','blue'],
      ['In Progress',prog,'Active field visits','navigation','amber'],
      ['Completed Today',done,'Finished for selected date','check-circle-2','green'],
      ['Upcoming',upcoming,'Scheduled ahead','clock-3','blue']
    ];
    shell.innerHTML='<section class="erp-page-hero fo-self-erp-hero"><div class="erp-page-hero-copy fo2-hero-copy"><span class="fo2-hero-icon" aria-hidden="true"><i data-lucide="briefcase-business"></i></span><div><span class="erp-page-eyebrow">HRMS / Field Operations</span><h1 class="erp-page-title">My Field Work</h1><p class="erp-page-desc">Open a visit to track the trip, add your summary and proof, then submit it.</p></div></div><div class="erp-page-actions"><label class="erp-field fo-self-date-field"><span>Date</span><input type="date" class="erp-input" data-fo-self-date value="'+esc(state.date)+'"></label><button type="button" class="erp-btn" data-fo-self-refresh><i data-lucide="refresh-cw"></i> Refresh</button>'+(access.can_self_create?'<button type="button" class="erp-btn primary" data-fo-self-add><i data-lucide="plus"></i> New Visit</button>':'')+'<button type="button" class="erp-btn" data-fo-self-goto-claims>My Claims</button></div></section>'+
      '<section class="erp-kpi-grid fo-self-erp-kpis">'+kpis.map(function(k){return'<article class="erp-kpi"><div class="fo-self-kpi-row"><div><div class="erp-kpi-label">'+esc(k[0])+'</div><div class="erp-kpi-value">'+esc(k[1])+'</div><div class="erp-kpi-note">'+esc(k[2])+'</div></div><span class="fo-self-kpi-icon '+k[4]+'"><i data-lucide="'+k[3]+'"></i></span></div></article>'}).join('')+'</section>'+
      '<section class="erp-toolbar fo-self-erp-toolbar"><div class="erp-tabs fo-self-erp-tabs">'+[['today','Today'],['upcoming','Upcoming'],['in_progress','In Progress'],['completed','Completed']].map(function(t){return'<button type="button" class="erp-tab'+(state.tab===t[0]?' active':'')+'" data-fo-self-tab="'+t[0]+'">'+t[1]+'</button>'}).join('')+'</div></section>'+
      '<div class="fo-self-layout fo-self-workbench fo-self-erp-workspace">'+
      '<div class="fo-self-panel fo-self-panel-assign"><header class="fo-self-panel-head"><div><h3><i data-lucide="briefcase-business"></i> '+esc(human(state.tab))+'</h3><p>Your assigned and self-created field visits.</p></div><span class="erp-chip blue">'+rows.length+' shown</span></header><div class="fo-self-cards" data-fo-self-cards>'+cardList(rows)+'</div></div>'+
      '<div class="fo-self-panel fo-self-panel-map'+(state.listMapOpen?' is-map-open':'')+'"><header class="fo-self-panel-head"><div><h3><i data-lucide="map"></i> Destinations</h3><p>'+(rows.length?'Pins for the visits in this list':'Nothing to map')+'</p></div><div class="foaw-list-map-actions"><button type="button" class="erp-btn" data-fo-self-list-map-refresh aria-label="Refresh map"><i data-lucide="refresh-cw"></i> Refresh map</button><button type="button" class="erp-btn fo-self-phone-map-toggle" data-fo-self-toggle-map aria-expanded="'+(state.listMapOpen?'true':'false')+'">'+(state.listMapOpen?'Hide map':'Show map')+'</button></div></header><div class="fo-self-map-wrap"><div class="fo-self-map" id="foSelfListMap" data-fo-self-list-map></div></div></div>'+
      '</div>';
    bindList();paintListMap(rows);
    var mapRefresh=shell.querySelector('[data-fo-self-list-map-refresh]');if(mapRefresh)mapRefresh.onclick=async function(){
      if(mapRefresh.disabled)return;mapRefresh.disabled=true;mapRefresh.textContent='Refreshing…';
      var center=null,zoom=null,date=state.date,tab=state.tab;
      try{if(state.map){center=state.map.getCenter();zoom=state.map.getZoom()}var data=await req(ep.data);if(!root.isConnected||state.view!=='list'||state.date!==date||state.tab!==tab)return;state.assignments=data.my_assignments||[];state.history=data.my_history_assignments||[];render();if(center&&state.map)state.map.setView(center,zoom);toast('Map data refreshed.')}catch(e){if(root.isConnected)toast(e.message||'Unable to refresh map.',true)}finally{if(mapRefresh.isConnected){mapRefresh.disabled=false;mapRefresh.textContent='Refresh map'}}
    };
    var toggle=shell.querySelector("[data-fo-self-toggle-map]");if(toggle)toggle.onclick=function(){state.listMapOpen=!state.listMapOpen;var panel=toggle.closest(".fo-self-panel-map");panel.classList.toggle("is-map-open",state.listMapOpen);toggle.setAttribute("aria-expanded",String(state.listMapOpen));toggle.textContent=state.listMapOpen?"Hide map":"Show map";if(state.listMapOpen&&state.map)setTimeout(function(){if(state.map)state.map.invalidateSize()},80)};
  }
  function cardList(rows){
    if(!rows.length)return'<div class="fo-self-empty"><strong>No visits here</strong>Assigned or self-created field visits will appear in this list.</div>';
    return rows.map(function(r){
      var id=Number(r.id),st=lifeStage(r)||statusOf(r),l=life(r);
      var action=l.work_started_at?'Ready to complete':(l.travel_started_at?'Check in at site':'Ready to start');
      if(isCompleted(r))action='View completed visit';
      return '<button type="button" class="fo-self-card'+(state.selectedId===id?' active':'')+'" data-fo-self-open="'+id+'">'+
        '<div class="fo-self-card-top"><div><span class="fo-self-card-number">VISIT '+esc(r.assignment_no||('#'+id))+'</span><strong>'+esc(r.title||r.work_type_name||'Field Work')+'</strong><small>'+esc(r.client_name||r.site_name||'Field site')+'</small></div><span class="fo-self-chip '+esc(st)+'">'+esc(human(st))+'</span></div>'+
        '<div class="fo-self-card-destination"><i data-lucide="map-pin"></i><span>'+esc(destLabel(r))+'</span></div>'+
        '<div class="fo-self-card-bottom"><span><i data-lucide="clock-3"></i> '+esc(timeLabel(r))+'</span><span class="fo-self-card-open">'+esc(action)+' <i data-lucide="arrow-right"></i></span></div></button>';
    }).join('');
  }
  function drawerHtml(){
    var a=state.detail&&Number(state.detail.id)===Number(state.selectedId)?state.detail:(byId(state.selectedId)||{}),id=Number((a||{}).id||state.selectedId);
    if(!id)return'<aside class="fo-self-drawer" data-fo-self-drawer aria-hidden="true"></aside><div class="fo-self-drawer-scrim" data-fo-self-drawer-close></div>';
    if(!a||!a.id)return'<aside class="fo-self-drawer open" data-fo-self-drawer aria-label="Assignment details"><div class="fo-self-drawer-head"><div class="fo-self-heading"><h2>Loading assignment…</h2><p>Fetching current assignment details.</p></div><button type="button" class="fo-self-drawer-close" data-fo-self-drawer-close aria-label="Close assignment details"><i data-lucide="x"></i></button></div></aside><div class="fo-self-drawer-scrim" data-fo-self-drawer-close></div>';
    var st=lifeStage(a)||statusOf(a);
    return'<aside class="fo-self-drawer open" data-fo-self-drawer aria-label="Assignment details">'+
      '<div class="fo-self-drawer-head"><div class="fo-self-heading"><h2>'+esc(a.title||a.work_type_name||'Field Work')+'</h2><p>'+esc(a.assignment_no||('FW-'+id))+' · '+esc(a.client_name||a.site_name||'Site TBD')+'</p><div style="margin-top:8px"><span class="fo-self-chip '+esc(st)+'">'+esc(human(st))+'</span></div></div><button type="button" class="fo-self-drawer-close" data-fo-self-drawer-close aria-label="Close assignment details"><i data-lucide="x"></i></button></div>'+
      '<div class="fo-self-drawer-body" data-fo-self-detail-slot>'+selectedDetailInner(a,true)+'</div></aside><div class="fo-self-drawer-scrim" data-fo-self-drawer-close></div>';
  }
  function selectedDetailInner(a,compact){
    var id=Number(a.id||state.selectedId),st=statusOf(a);
    return(compact?'':'<div class="fo-self-heading" style="margin:0"><h2 style="margin:0;font-size:15px">'+esc(a.title||a.work_type_name||'Field Work')+'</h2><p style="margin:4px 0 0">'+esc(a.assignment_no||('FW-'+id))+' · '+esc(a.client_name||a.site_name||'Site TBD')+'</p><div style="margin-top:8px"><span class="fo-self-chip '+esc(st)+'">'+esc(human(st))+'</span></div></div>')+
      '<div class="fo-self-detail-actions">'+detailActions(a)+'</div>'+
      '<div class="fo-self-stepper">'+stepperHtml(a)+'</div>'+completionFormHtml(a)+
      '<div class="fo-self-tabs" style="margin:0">'+[['overview','Overview'],['location','Location'],['proof','Proof & Notes'],['review','Review & Approve']].map(function(t){return'<button type="button" class="fo-self-tab'+(state.detailTab===t[0]?' active':'')+'" data-fo-self-dtab="'+t[0]+'">'+t[1]+'</button>'}).join('')+'</div>'+
      '<div data-fo-self-detail-body>'+detailBody(a)+'</div>'+(compact?actionHistoryHtml(a):'');
  }
  function actionHistoryHtml(a){var events=Array.isArray(a.events)?a.events.slice().reverse():[];if(!events.length)return'<section class="fo-self-history"><h3>Action History</h3><div class="fo-self-empty">No recorded assignment actions yet.</div></section>';return'<section class="fo-self-history"><h3>Action History</h3><div class="fo-self-history-list">'+events.slice(0,6).map(function(e){var title=e.event_type||e.title||e.action||'Assignment update',detail=e.notes||e.description||e.message||'',when=e.occurred_at||e.created_at||e.logged_at||'';return'<div class="fo-self-history-item"><i class="fo-self-history-dot"></i><div><strong>'+esc(human(String(title)))+'</strong>'+(detail?'<span>'+esc(detail)+'</span>':'')+'</div><time>'+esc(when||'—')+'</time></div>'}).join('')+'</div></section>'}
  function closeDrawer(){if(state.detailMap){try{state.detailMap.remove()}catch(e){}state.detailMap=null;}state.visitRoute=null;state.visitRouteId=0;state.view='list';state.selectedId=0;state.detail=null;state.detailTab='overview';state.showCompletion=false;state.completionNote='';render()}
  function workRecordHtml(a){
    var started=!!life(a).travel_started_at,working=!!life(a).work_started_at&&!isCompleted(a),closed=isCompleted(a);
    var note=state.completionNote||a.employee_notes||'';
    var required=Number(a.proof_required||0)===1,count=Number(a.proof_count||0);
    var proof='<div class="fo-self-proof-status"><span class="fo-self-chip '+(required&&!count?'assigned':'completed')+'">'+(required?'Proof required':'Proof optional')+'</span><span>'+count+' file'+(count===1?'':'s')+'</span>'+(started&&!closed?'<button type="button" class="fo-self-btn" data-fo-self-proof><i data-lucide="paperclip"></i> Add proof</button>':'')+'</div>';
    if(closed)return '<p class="fo-visit-note">'+esc(['submitted','manager_review'].indexOf(statusOf(a))>=0?'This visit is with your manager for review.':'This visit is complete. Tracking has stopped.')+'</p>'+(note?'<p class="fo-visit-summary">'+esc(note)+'</p>':'')+proof;
    if(!started)return '<p class="fo-visit-note">Start the visit to begin tracking. After you check in, write the work summary and attach proof here. Completing the visit stops tracking and submits it.</p>';
    return '<label class="fo-self-field"><span>Work summary</span><textarea class="fo-self-textarea" data-fo-self-completion-notes maxlength="2000" placeholder="What was completed at the site?">'+esc(note)+'</textarea></label>'+proof+(working?'<p class="fo-visit-note">Completing stops tracking and submits the visit. A clean visit finishes on its own. If the route or proof needs a check, it goes to your manager.</p>':'<p class="fo-visit-note">Proof can be added during travel. Check in at the site before completing the visit.</p>');
  }
  function visitChipTone(st){
    st=String(st||'').toLowerCase();
    if(['completed','approved','work_completed'].indexOf(st)>=0)return 'good';
    if(['rejected','cancelled'].indexOf(st)>=0)return 'danger';
    if(['tracking_active','travelling','working','at_site','in_progress','submitted','manager_review'].indexOf(st)>=0)return 'info';
    return 'amber';
  }
  function visitMetric(icon,tone,label,value,note){
    var shown=value||'—';
    var tip=[label,shown,note||''].filter(Boolean).join(' — ');
    return'<article class="foaw-icl-metric" title="'+esc(tip)+'"><span class="foaw-icl-metric-icon '+tone+'"><i data-lucide="'+icon+'"></i></span><div><span>'+esc(label)+'</span><strong>'+esc(shown)+'</strong><small>'+esc(note||'')+'</small></div></article>';
  }
  function visitDestinationMetric(a){
    var address=String(destLabel(a)), label=String(a.site_name||a.client_name||address);
    if(label.length>48)label=label.split(',').slice(0,2).join(',').trim();
    return '<article class="foaw-icl-metric foaw-destination-metric"><span class="foaw-icl-metric-icon blue"><i data-lucide="map-pin"></i></span><div><span>Destination</span><strong class="foaw-destination-label">'+esc(label)+'</strong><details class="foaw-address-details"><summary>Full address</summary><p>'+esc(a.destination_address||address)+'</p></details></div></article>';
  }
  function visitShortcut(tab,icon,tone,title,copy){
    return'<button type="button" class="foaw-icl-shortcut" data-fo-self-dtab="'+tab+'"><span class="foaw-icl-shortcut-icon '+tone+'"><i data-lucide="'+icon+'"></i></span><span><strong>'+esc(title)+'</strong><small>'+esc(copy)+'</small></span><i data-lucide="arrow-up-right"></i></button>';
  }
  function visitPanel(title,icon,inner,aside){
    return'<section class="foaw-icl-card'+(aside?' foaw-card-aside':'')+'"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="'+icon+'"></i></span><h3>'+esc(title)+'</h3></header><div class="foaw-icl-card-body">'+inner+'</div></section>';
  }
  function visitPanelTitle(tab){
    if(tab==='location')return['Assignment Location','Recorded destination, GPS route and visit check-in evidence.'];
    if(tab==='proof')return['Proof & Notes','Evidence files and your completion notes for this visit.'];
    if(tab==='review')return['Submit & Review','Complete the visit and track manager review status.'];
    return['Assignment Overview','Progress, schedule, instructions and recent activity for this field visit.'];
  }
  function visitMilestones(a){
    var l=life(a);
    return[
      {label:'Start Travel',done:!!l.travel_started_at,date:l.travel_started_at||''},
      {label:'Check In',done:!!l.checked_in_at,date:l.checked_in_at||''},
      {label:'Start Work',done:!!l.work_started_at,date:l.work_started_at||''},
      {label:'Add Proof',done:Number(a.proof_count||0)>0,date:''},
      {label:'Submit',done:isCompleted(a),date:a.completed_at||a.submitted_at||''}
    ];
  }
  function renderVisitPage(){
    var draft=shell.querySelector('[data-fo-self-completion-notes]')||shell.querySelector('[data-fo-self-notes]');
    if(draft)state.completionNote=draft.value;
    var a=state.detail&&Number(state.detail.id)===Number(state.selectedId)?state.detail:(byId(state.selectedId)||{});
    var id=Number(a.id||state.selectedId);
    if(!id){state.view='list';renderList();return}
    if(!a.id){shell.innerHTML='<article class="foaw-workspace foaw-icl"><button type="button" class="foaw-icl-btn" data-fo-self-back><i data-lucide="arrow-left"></i> Back</button><p class="foaw-hint" style="padding:18px">Loading visit…</p></article>';bindDetailActions(a,false);return}
    var st=lifeStage(a)||statusOf(a);
    var tabs=[['overview','Overview','layout-dashboard'],['location','Location','map-pin'],['proof','Proof & Notes','files'],['review','Submit & Review','clipboard-check']];
    var stages=visitMilestones(a);
    var completed=stages.filter(function(s){return s.done}).length;
    var proofCount=Number(a.proof_count||0);
    var destination=destLabel(a);
    var panelTitle=visitPanelTitle(state.detailTab);
    var chip=visitChipTone(st);
    shell.innerHTML='<article class="foaw-workspace foaw-icl">'+
      '<header class="foaw-icl-hero">'+
        '<div class="foaw-icl-hero-copy"><span class="foaw-icl-hero-icon"><i data-lucide="briefcase-business"></i></span><div>'+
          '<div class="foaw-icl-kicker">HRMS / Field Operations / My Field Work</div>'+
          '<div class="foaw-icl-title-row"><h1>'+esc(a.title||a.work_type_name||'Field Visit')+'</h1>'+
          '<span class="foaw-icl-chip '+chip+'"><i data-lucide="circle"></i> '+esc(human(st))+'</span></div>'+
          '<p>'+esc(a.assignment_no||('FW-'+id))+' · '+esc(a.work_type_name||'Field Work')+'</p>'+
        '</div></div><div class="foaw-icl-hero-actions"><button type="button" class="foaw-icl-btn" data-fo-self-back><i data-lucide="arrow-left"></i> Back</button>'+detailActions(a)+'</div></header>'+trackingRecoveryHint(a)+
      '<div class="foaw-icl-metrics" aria-label="Visit summary">'+
        visitDestinationMetric(a)+
        visitMetric('calendar-days','amber','Schedule',a.assignment_date||'Not scheduled',(timeLabel(a)===String(a.assignment_date||'')?'Planned visit date':timeLabel(a)||'Planned visit date'))+
        visitMetric('briefcase-business','purple','Work type',a.work_type_name||'General','Assignment category')+
        visitMetric('target','green','Progress',completed+' / '+stages.length,proofCount+' proof file'+(proofCount===1?'':'s'))+
      '</div>'+
      '<nav class="foaw-icl-tabs" role="tablist" aria-label="Visit workspace sections">'+tabs.map(function(t){
        return'<button type="button" class="'+(state.detailTab===t[0]?'is-active':'')+'" data-fo-self-dtab="'+t[0]+'" aria-current="'+(state.detailTab===t[0]?'page':'false')+'"><i data-lucide="'+t[2]+'"></i> '+t[1]+'</button>';
      }).join('')+'</nav>'+
      '<section class="foaw-icl-panel'+(state.detailTab==='location'?' is-location':'')+'">'+
        '<div class="foaw-icl-panel-head"><div><h2>'+esc(panelTitle[0])+'</h2><p>'+esc(panelTitle[1])+'</p></div>'+
        '<span class="foaw-icl-count">'+esc(human(st))+'</span></div>'+
        '<div class="foaw-content foaw-icl-panel-body'+(state.detailTab==='location'?' foaw-location-content':'')+'" role="tabpanel">'+
          (state.detailTab==='review'?completionFormHtml(a):'')+detailBody(a)+
        '</div></section></article>';
    bindDetailActions(a,false);
  }
  function paintVisitMap(a){
    if(state.visitMap){try{state.visitMap.remove()}catch(e){}state.visitMap=null}
    var el=document.getElementById('foSelfVisitMap');if(!el||!window.L)return;
    var lat=parseFloat(a.destination_lat),lng=parseFloat(a.destination_lng);
    if(!isFinite(lat)||!isFinite(lng))return;
    state.visitMap=window.L.map(el,{zoomControl:true}).setView([lat,lng],14);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(state.visitMap);
    window.L.marker([lat,lng]).addTo(state.visitMap);
    setTimeout(function(){try{if(state.visitMap)state.visitMap.invalidateSize()}catch(e){}},80);
  }
  function bindList(){var d=shell.querySelector('[data-fo-self-date]');if(d)d.onchange=function(){state.date=d.value||today();state.selectedId=0;state.detail=null;render()};var rf=shell.querySelector('[data-fo-self-refresh]');if(rf)rf.onclick=function(){reload()};shell.querySelectorAll('[data-fo-self-tab]').forEach(function(b){b.onclick=function(){state.tab=b.getAttribute('data-fo-self-tab');state.selectedId=0;state.detail=null;render()}});shell.querySelectorAll('[data-fo-self-open]').forEach(function(b){b.onclick=function(){openDetail(Number(b.getAttribute('data-fo-self-open')))}});shell.querySelectorAll('[data-fo-self-drawer-close]').forEach(function(b){b.onclick=function(){closeDrawer()}});var cl=shell.querySelector('[data-fo-self-goto-claims]');if(cl)cl.onclick=function(){window.location.hash='field-operations-my-claims'};var ad=shell.querySelector('[data-fo-self-add]');if(ad)ad.onclick=openSelfCreate}
  function bindSelectedPanel(){var a=state.detail&&Number(state.detail.id)===Number(state.selectedId)?state.detail:byId(state.selectedId);if(!a||!a.id)return;bindDetailActions(a,true)}

  function paintListMap(rows){
    if(state.visitMap){try{state.visitMap.remove()}catch(e){}state.visitMap=null}
    var el=document.getElementById('foSelfListMap');if(!el||!window.L)return;
    if(state.map){try{state.map.remove()}catch(e){}state.map=null;state.mapMarkers=[]}
    var pts=[];rows.forEach(function(r){var lat=parseFloat(r.destination_lat),lng=parseFloat(r.destination_lng);if(isFinite(lat)&&isFinite(lng))pts.push([lat,lng,r])});
    var selected=state.selectedId?byId(state.selectedId):null;var selLat=selected?parseFloat(selected.destination_lat):NaN,selLng=selected?parseFloat(selected.destination_lng):NaN;
    var center=(isFinite(selLat)&&isFinite(selLng))?[selLat,selLng]:(pts.length?pts[0]:[17.385,78.4867]);
    state.map=L.map(el,{zoomControl:true}).setView(center,(isFinite(selLat)&&isFinite(selLng))?14:(pts.length?12:11));
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(state.map);
    pts.forEach(function(p){
      var isSel=Number(p[2].id)===Number(state.selectedId);
      var m=L.marker([p[0],p[1]],isSel?{opacity:1}:{opacity:.85}).addTo(state.map).bindPopup(esc(p[2].title||'Field Work'));
      if(isSel){try{m.openPopup()}catch(e){}}
      state.mapMarkers.push(m);
      m.on('click',function(){openDetail(Number(p[2].id))});
    });
    var ownLocation=null;
    rows.forEach(function(r){var t=r.tracking||{},lat=parseFloat(t.last_lat),lng=parseFloat(t.last_lng);if(isFinite(lat)&&isFinite(lng)&&!ownLocation)ownLocation=[lat,lng,r]});
    if(ownLocation){L.circleMarker([ownLocation[0],ownLocation[1]],{radius:8,color:'var(--fos-blue)',weight:2,fillOpacity:.8}).addTo(state.map).bindPopup('Your current tracked location');}
    if(pts.length>1&&!(isFinite(selLat)&&isFinite(selLng))){try{state.map.fitBounds(pts.map(function(p){return[p[0],p[1]]}),{padding:[24,24]})}catch(e){}}
    setTimeout(function(){try{state.map.invalidateSize()}catch(e){}},80);
  }

  function hydrateNotesFromAssignment(a){
    if(!a)return;
    if(!state.completionNote)state.completionNote=a.employee_notes_draft||a.employee_notes||'';
    if(!state.siteObservations)state.siteObservations=a.site_observations||'';
    if(!state.issueNotes)state.issueNotes=a.issue_notes||'';
    if(!state.followUpNotes)state.followUpNotes=a.follow_up_notes||'';
    if(!state.notesSavedAt)state.notesSavedAt=a.employee_notes_saved_at||'';
  }
  async function openDetail(id){
    id=Number(id)||0;if(!id)return;
    var same=Number(state.selectedId)===id&&state.view==='detail';
    if(Number(state.selectedId)!==id){state.visitRoute=null;state.visitRouteId=0;state.visitRouteError=false;state.completionNote='';state.siteObservations='';state.issueNotes='';state.followUpNotes='';state.notesSavedAt='';state.mapPreserveView=false;state.liveGps=null;state.liveGpsAt=0;state.liveGpsError=''}
    if(state.map){try{state.map.remove()}catch(e){}state.map=null;state.mapMarkers=[]}
    state.selectedId=id;state.view='detail';state.detail=byId(id);state.budgetPreview=null;
    hydrateNotesFromAssignment(state.detail);
    if(!same){state.detailTab='overview';state.showCompletion=false}
    render();
    try{
      var d=await req(ep.assignmentDetail+'?assignment_id='+encodeURIComponent(id));
      if(!root.isConnected||state.view!=='detail'||Number(state.selectedId)!==id)return;
      state.detail=d.assignment||d;
      hydrateNotesFromAssignment(state.detail);
      if(Number(state.selectedId)===id)render();
    }catch(e){
      toast(e.message,true);
      if(Number(state.selectedId)===id && !(state.detail&&state.detail.id)){
        state.view='list';state.selectedId=0;state.detail=null;render();
      }
    }
  }

  var employeeRoutePending=null, employeeRouteOwner=0;
  function loadEmployeeRoute(id,force){
    id=Number(id);if(!ep.routeSummary||!id)return Promise.resolve(false);
    if(employeeRoutePending&&employeeRouteOwner===id)return employeeRoutePending;
    if(!force&&state.visitRouteId===id&&state.visitRoute&&!state.visitRouteError)return Promise.resolve(true);
    employeeRouteOwner=id;state.visitRouteLoading=true;state.visitRouteError=false;
    var request=req(ep.routeSummary+'?assignment_id='+encodeURIComponent(id)+(force?'&_='+Date.now():''));
    var task=request.then(function(route){
      if(!root.isConnected||employeeRoutePending!==task||Number(state.selectedId)!==id||state.view!=='detail')return false;
      state.visitRoute=route||{};state.visitRouteId=id;state.visitRouteError=false;state.visitRouteLoading=false;
      if(state.detailTab==='location')render();return true;
    }).catch(function(){
      if(root.isConnected&&employeeRoutePending===task&&Number(state.selectedId)===id){state.visitRouteError=true;state.visitRouteLoading=false;if(state.view==='detail'&&state.detailTab==='location')render()}
      return false;
    }).finally(function(){if(employeeRoutePending===task){employeeRoutePending=null;employeeRouteOwner=0;state.visitRouteLoading=false}});
    employeeRoutePending=task;return task;
  }
  function refreshEmployeeMap(a,button){
    if(button.disabled)return;
    button.disabled=true;button.setAttribute('aria-busy','true');button.textContent='Refreshing…';
    state.mapPreserveView=!!state.detailMap;
    Promise.all([loadEmployeeRoute(Number(a.id),true),refreshGpsStatus(a,true)]).then(function(results){var ok=results[0]&&results[1];
      if(root.isConnected&&state.view==='detail'&&Number(state.selectedId)===Number(a.id)&&state.detailTab==='location')toast(ok?'Map data refreshed.':'Unable to refresh map. Existing route retained.',!ok);
    }).finally(function(){if(button.isConnected){button.disabled=false;button.removeAttribute('aria-busy');button.textContent='Refresh map'}});
  }
  function employeeRecordedPoints(){
    var raw=state.visitRoute&&state.visitRoute.actual_route;
    var items=raw&&Array.isArray(raw.points)?raw.points:[];
    return items.map(function(p){var lat=Number(p.lat!==undefined?p.lat:p.latitude),lng=Number(p.lng!==undefined?p.lng:(p.lon!==undefined?p.lon:p.longitude));return isFinite(lat)&&isFinite(lng)&&Math.abs(lat)<=90&&Math.abs(lng)<=180?[lat,lng]:null}).filter(Boolean);
  }
  function formatKmSelf(meters){var m=Number(meters);if(!isFinite(m)||m<=0)return'';return(m/1000).toFixed(m>=10000?1:2)+' km'}
  function formatEtaSelf(seconds){var s=Number(seconds);if(!isFinite(s)||s<=0)return'';var mins=Math.round(s/60);if(mins<60)return mins+' min';return Math.floor(mins/60)+' h '+(mins%60)+' min'}
  function formatBytesSelf(n){n=Number(n);if(!isFinite(n)||n<=0)return'';if(n<1024)return n+' B';if(n<1048576)return(n/1024).toFixed(1)+' KB';return(n/1048576).toFixed(1)+' MB'}
  function liveGpsFresh(){return !!(state.liveGps&&state.liveGpsAt&&(Date.now()-state.liveGpsAt)<120000)}
  function applyLiveGps(pos){
    var coords=pos&&pos.coords;if(!coords)return;
    var age=typeof pos.timestamp==='number'?Math.max(0,Date.now()-pos.timestamp):0;
    if(age>180000){state.liveGps=null;state.liveGpsError='Location is stale. Waiting for a fresh GPS fix.';state.liveGpsAt=0;return}
    state.liveGps={lat:coords.latitude,lng:coords.longitude,accuracy:coords.accuracy||null,age:age};
    state.liveGpsError='';
    state.liveGpsAt=Date.now();
    paintLiveGpsMarker();
  }
  function paintLiveGpsMarker(){
    if(!state.detailMap||!window.L||!liveGpsFresh())return;
    try{if(state.liveMarker)state.detailMap.removeLayer(state.liveMarker)}catch(e){}
    state.liveMarker=L.circleMarker([state.liveGps.lat,state.liveGps.lng],{radius:9,color:'#166534',fillColor:'#22c55e',fillOpacity:.95}).addTo(state.detailMap).bindPopup('Current GPS · fresh');
  }
  function requestLiveGps(force){
    if(externalCollection()){state.liveGpsError='Waiting for stored Tracking locations.';return;}
    if(!navigator.geolocation){state.liveGpsError='GPS is unavailable in this browser.';return}
    if(state.liveGpsPending)return;
    function run(){
      state.liveGpsPending=true;
      navigator.geolocation.getCurrentPosition(function(pos){
        state.liveGpsPending=false;
        applyLiveGps(pos);
      },function(err){
        state.liveGpsPending=false;
        state.liveGps=null;state.liveGpsAt=0;
        state.liveGpsError=err&&err.code===1?'Location permission denied. The visit stays open without a new GPS prompt.':(err&&err.code===2?'GPS signal unavailable.':'Unable to read current location.');
      },{enableHighAccuracy:true,timeout:12000,maximumAge:120000});
    }
    if(!force && navigator.permissions && navigator.permissions.query){
      navigator.permissions.query({name:'geolocation'}).then(function(status){
        if(status && status.state==='granted')run();
        else state.liveGpsError='GPS stays off until you choose Recalculate route.';
      }).catch(function(){if(liveGpsFresh())paintLiveGpsMarker()});
      return;
    }
    run();
  }
  function renderMobileDetail(){
    var a=state.detail||byId(state.selectedId)||{};var id=Number(a.id||state.selectedId);var st=statusOf(a);
    shell.innerHTML='<div class="fo-self-mobile-detail"><button type="button" class="fo-self-back" data-fo-self-back>&larr; Back to My Field Work</button>'+
      '<div class="fo-self-detail-head"><div class="fo-self-heading"><h1>'+esc(a.title||'Field Work')+'</h1><p>'+esc(a.assignment_no||('FW-'+id))+' · '+esc(timeLabel(a))+' · '+esc(destLabel(a))+'</p><div style="margin-top:8px"><span class="fo-self-chip '+esc(st)+'">'+esc(human(st))+'</span></div></div></div>'+
      '<div class="fo-self-detail-actions" style="margin-bottom:12px">'+detailActions(a)+'</div>'+
      '<div class="fo-self-stepper">'+stepperHtml(a)+'</div>'+completionFormHtml(a)+
      '<div class="fo-self-tabs">'+[['overview','Overview'],['location','Location'],['proof','Proof & Notes'],['review','Review & Approve']].map(function(t){return'<button type="button" class="fo-self-tab'+(state.detailTab===t[0]?' active':'')+'" data-fo-self-dtab="'+t[0]+'">'+t[1]+'</button>'}).join('')+'</div>'+
      '<div class="fo-self-panel" style="min-height:0"><div class="fo-self-panel-body" data-fo-self-detail-body>'+detailBody(a)+'</div></div></div>';
    bindDetailActions(a,false);
  }
  // One user-facing action for each stage; proof and notes live in completion.
  function visitTrackingStatus(a){
    var t=a&&a.tracking||{},sid=Number(a&&a.tracking_session_id||0);
    if(!sid)return 'not_linked';
    if(Number(t.id||0)!==sid)return 'unavailable';
    return String(t.status||'unavailable').toLowerCase();
  }
  function externalCollection(){
    return !!(window.ERPTrackingClient&&window.ERPTrackingClient.externalCollectorEnvironment&&window.ERPTrackingClient.externalCollectorEnvironment());
  }
  function diagFromAssignment(a){
    var t=(a&&a.tracking)||{},sid=Number(a&&a.tracking_session_id||0);
    if(Number(t.id||0)!==sid)t={};
    var active=String(t.status||'')==='active';
    var confirmed=active&&t.gps_confirmed===true;
    var client=state.activeClient;
    var watchOn=!!(client&&Number(client.state.sessionId)===sid&&client.state.watchId!==null);
    var queueCount=(client&&client.getDiagnostics)?Number((client.getDiagnostics().queue_count)||0):((window.ERPTrackingQueue&&window.ERPTrackingQueue.count)?window.ERPTrackingQueue.count():0);
    return {phase: t.diagnostic_phase||'server_session_only', phase_label:t.diagnostic_label||'Tracking status unavailable',
      server_session:t.status||'Unavailable', gps_confirmed:confirmed, session_id:sid,
      last_gps_received:t.last_point_received_at||'No stored observation',last_provider:t.last_provider||'Not recorded',
      last_validation_status:t.last_validation_status||'Not recorded', location_age_seconds:t.location_age_seconds,
      accuracy:t.last_accuracy_meters,
      browser_collector:externalCollection()?'Native collector — waiting for server GPS':(watchOn?'Active':(active?'Standby / not started':'Off')),
      queue_count:queueCount,
      last_error:state.lastGpsError||''};
  }
  function gpsDiagnosticsHtml(a){
    var d=diagFromAssignment(a);if(!d.session_id)return '';
    var chip=d.gps_confirmed?'good':(d.server_session==='active'?'warn':'slate');
    var fields=[['Server session',d.server_session],['Session ID',String(d.session_id)],['Last GPS received',d.last_gps_received],['Last provider',d.last_provider],['Last observation quality',d.last_validation_status],['Accuracy',d.accuracy!=null?Number(d.accuracy).toFixed(0)+' m':'Not recorded'],['Browser collector',d.browser_collector],['Offline queue',String(d.queue_count||0)]];
    if(d.last_error)fields.push(['Last GPS error',d.last_error]);
    return '<section class="fo-gps-diag" data-fo-gps-diag><div class="fo-gps-diag-head"><div><h3>GPS Tracking Status</h3><p>'+esc(d.phase_label)+'</p></div><span class="fo-gps-diag-chip '+chip+'">'+(d.gps_confirmed?'GPS confirmed':'GPS not confirmed')+'</span></div><div class="fo-gps-diag-body"><div class="fo-gps-diag-grid">'+fields.map(function(f){return '<div><span>'+esc(f[0])+'</span><strong>'+esc(f[1])+'</strong></div>'}).join('')+'</div><div class="fo-gps-diag-actions">'+
      (!externalCollection()&&d.server_session==='active'?'<button type="button" class="foaw-icl-btn" data-fo-self-retry-gps><i data-lucide="radio-tower"></i> Retry browser GPS</button>':'')+
      '<button type="button" class="foaw-icl-btn" data-fo-self-refresh-gps><i data-lucide="refresh-cw"></i> Refresh Tracking Data</button></div></div></section>';
  }
  function explainCaptureFailure(result){
    if(!result)return 'No GPS result returned.';
    if(result.cancelled)return 'GPS capture was cancelled.';
    if(result.native||result.blocked)return 'Browser GPS is not active in this environment.';
    if(result.queued)return result.message||'GPS was queued offline and is not synchronized yet.';
    var data=result.data||{};
    var reason=String(result.reason||data.reason||'');
    var message=String(result.message||data.message||'');
    if(message)return message;
    if(reason)return 'GPS upload rejected: '+reason;
    if(result.success===false)return 'GPS upload failed without a server reason.';
    return 'GPS was captured but storage was not confirmed.';
  }
  function humanizeTrackingStatus(status,data){
    data=data||{};
    status=String(status||'');
    if(status.indexOf('location_permission_')===0){
      var perm=status.replace('location_permission_','');
      if(perm==='denied')return 'Location permission denied. Enable location access and retry browser GPS.';
      if(perm==='prompt')return 'Location permission is required. Allow location access when prompted.';
      if(perm==='granted')return '';
      return 'Location permission state: '+perm;
    }
    var map={
      location_permission_denied:'Location permission denied. Enable location access and retry browser GPS.',
      location_unavailable:'GPS signal unavailable on this device.',
      location_insecure_context:'Browser GPS requires HTTPS or localhost.',
      location_stale:'Waiting for a fresh GPS observation.',
      location_timeout:'GPS timed out while waiting for a fix.',
      geolocation_unavailable:'Geolocation is not available in this browser.',
      location_storage_failed:'Could not store GPS on this device'+(data.message?(': '+data.message):'.'),
      location_uuid_failed:'Could not generate a secure GPS observation id.',
      location_upload_failed:data.message||data.reason||'GPS upload was not accepted by the server.',
      location_pending:data.message||data.reason||'GPS upload is pending confirmation.',
      location_network_failed_queued:data.message||'Network error. GPS was queued for later sync.',
      location_queued_offline:'Device is offline. GPS was queued for later sync.',
      network_offline:'You are offline. GPS will queue until connection returns.',
      heartbeat_rejected:'Tracking heartbeat was rejected by the server.',
      heartbeat_failed:'Tracking heartbeat failed.'
    };
    return map[status]||'';
  }
  async function confirmBrowserGps(client,a,opts){
    opts=opts||{};
    if(!client)throw new Error('Tracking client is not available.');
    if(externalCollection()||client.browserBlocked()){
      return {success:false,skipped:true,message:'Browser GPS is not used in this environment.'};
    }
    state._gpsUserAction=!!opts.userAction;
    try{
      client.startGps();
      var result=await client.captureOnce();
      if(result&&result.success===true){
        var quality=result.data&&result.data.validation;
        state.lastGpsError=quality&&quality.status!=='valid'?'Location stored, but accuracy is insufficient for live GPS.':'';
        if(typeof client.flushQueue==='function'){
          try{await client.flushQueue();}catch(ignore){}
        }
        if(a&&Number(a.id)){
          await refreshGpsStatus(a,true);
          state.visitRouteId=0;
          if(opts.refreshMap!==false)await loadEmployeeRoute(Number(a.id),true);
        }
        return {success:true,result:result};
      }
      if(result&&result.queued){
        if(typeof client.flushQueue==='function'){
          try{await client.flushQueue();}catch(ignore){}
        }
        var msg=explainCaptureFailure(result);
        state.lastGpsError=msg;
        return {success:false,queued:true,message:msg,result:result};
      }
      var fail=explainCaptureFailure(result);
      state.lastGpsError=fail;
      return {success:false,message:fail,result:result};
    }finally{
      state._gpsUserAction=false;
    }
  }
  function isTerminalTracking(status){return ['failed','completed','cancelled'].indexOf(status)>=0;}
  function trackingRecoveryHint(a){
    if(isCompleted(a)||['rejected','cancelled'].indexOf(statusOf(a))>=0||!Number(a.tracking_session_id||0))return '';
    var status=visitTrackingStatus(a),msg=isTerminalTracking(status)?'Tracking interrupted. Restart Tracking to continue this assignment. Earlier GPS evidence remains in its original session.':status==='paused'?'Tracking is paused. Resume Tracking before checking in.':status!=='active'?'Tracking status unavailable. Retry Tracking Connection; no new session will be created until the previous status is verified.':'';
    return msg?'<p class="foaw-hint" role="status">'+esc(msg)+'</p>':'';
  }
  function detailActions(a){
    var st=statusOf(a),l=life(a),stage=lifeStage(a),html='';
    if(['submitted','manager_review','approved','completed','rejected','cancelled'].indexOf(st)>=0){
      return '<span class="fo-self-muted-action">'+esc(['submitted','manager_review'].indexOf(st)>=0?'Visit submitted for review.':'Visit closed.')+'</span>';
    }
    var sid=Number(a.tracking_session_id||0),trackingState=visitTrackingStatus(a);
    var hasSession=sid>0 && (st==='tracking_active'||!!l.travel_started_at||!!l.work_started_at);
    var resumeBtn='';
    if(hasSession){
      var action=trackingState==='active'?['play','Continue Visit']:trackingState==='paused'?['play','Resume Tracking']:isTerminalTracking(trackingState)?['refresh-cw','Restart Tracking']:['refresh-cw','Retry Tracking Connection'];
      resumeBtn='<button type="button" class="foaw-icl-btn primary" data-fo-self-resume><i data-lucide="'+action[0]+'"></i> '+action[1]+'</button>';
    }else if(st==='tracking_active'){
      resumeBtn='<button type="button" class="foaw-icl-btn primary" data-fo-self-travel><i data-lucide="refresh-cw"></i> Restart Tracking</button>';
    }
    if(!l.travel_started_at && ['assigned','accepted','draft'].indexOf(st)>=0 && st!=='tracking_active'){
      html='<button type="button" class="foaw-icl-btn primary" data-fo-self-travel><i data-lucide="navigation"></i> Start Visit</button>';
    } else if(!l.work_started_at && (stage==='travelling'||stage==='at_site'||stage==='tracking_active'||st==='tracking_active')){
      html=resumeBtn+'<button type="button" class="foaw-icl-btn" data-fo-self-checkin '+(trackingState==='active'?'':'disabled')+'><i data-lucide="map-pin-check"></i> Check In &amp; Start Work</button>';
    } else if(stage==='working'||!!l.work_started_at){
      html=resumeBtn+'<button type="button" class="foaw-icl-btn" data-fo-self-finish><i data-lucide="check-circle-2"></i> Complete Visit</button>';
    }
    var lat=parseFloat(a.destination_lat),lng=parseFloat(a.destination_lng);
    if(isFinite(lat)&&isFinite(lng))html+='<button type="button" class="foaw-icl-btn" data-fo-self-nav><i data-lucide="route"></i> Navigate</button>';
    return html||'<span class="fo-self-muted-action">No actions available for this status.</span>';
  }
  function stepperHtml(a){
    var l=life(a),completed=isCompleted(a);
    var steps=[{l:'Start Visit',done:!!l.travel_started_at},{l:'Check In & Start Work',done:!!l.work_started_at},{l:'Complete Visit',done:completed}];
    var current=steps.findIndex(function(step){return !step.done});
    return '<span class="fo-self-journey-label">VISIT PROGRESS</span>'+steps.map(function(step,i){return '<span class="fo-self-step'+(step.done?' done':'')+(i===current?' current':'')+'"><b>'+(step.done?'✓':String(i+1))+'</b> '+step.l+'</span>'}).join('');
  }
  function completionFormHtml(a){
    if(!state.showCompletion || isCompleted(a))return '';
    var required=Number(a.proof_required||0)===1,hasProof=Number(a.proof_count||0)>0;
    return '<form class="fo-self-completion" data-fo-self-completion-form>'+
      '<div class="fo-self-completion-head"><strong>Finish this visit</strong><p>Review your notes and evidence before completing the visit. Tracking stops only after the server accepts the completion.</p></div>'+
      '<label class="fo-self-field"><span>Work summary / notes</span><textarea class="fo-self-textarea" data-fo-self-completion-notes maxlength="2000" placeholder="What was completed at the site?">'+esc(state.completionNote||a.employee_notes||'')+'</textarea></label>'+
      '<div class="fo-self-proof-status"><span class="foaw-icl-chip '+(required&&!hasProof?'amber':'good')+'">'+(required?'Proof required':'Proof optional')+'</span><span>'+Number(a.proof_count||0)+' uploaded</span><button type="button" class="foaw-icl-btn" data-fo-self-proof><i data-lucide="camera"></i> Add proof</button></div>'+
      '<div class="fo-self-completion-actions"><button type="button" class="foaw-icl-btn" data-fo-self-completion-cancel>Cancel</button><button type="submit" class="foaw-icl-btn primary" '+(state.busy?'disabled':'')+'>Confirm completion</button></div></form>';
  }
  function detailBody(a){
    if(state.detailTab==='location')return locationTab(a);
    if(state.detailTab==='proof')return proofNotesWorkspace(a);
    if(state.detailTab==='review')return reviewWorkspace(a);
    return overviewWorkspace(a);
  }
  function overviewWorkspace(a){
    var stages=visitMilestones(a),done=isCompleted(a);
    var completed=stages.filter(function(s){return s.done}).length;
    var progress=Math.round((completed/stages.length)*100);
    var steps=stages.map(function(stage,index){
      return'<div class="foaw-milestone'+(stage.done?' is-done':'')+'"><span class="foaw-step-icon">'+(stage.done?'<i data-lucide="check"></i>':(index+1))+'</span><strong>'+esc(stage.label)+'</strong>'+(stage.date?'<small>'+esc(String(stage.date))+'</small>':'')+'</div>';
    }).join('');
    var progressPanel=visitPanel('Your Work Progress','target',
      '<div class="foaw-progress-heading"><span>Recorded milestones</span><strong>'+completed+' of '+stages.length+'</strong></div>'+
      '<div class="foaw-progress-track" role="progressbar" aria-valuenow="'+completed+'" aria-valuemin="0" aria-valuemax="5"><span style="width:'+progress+'%"></span></div>'+
      '<div class="foaw-milestones">'+steps+'</div>'+
      '<p class="foaw-hint">'+(done?'Your field visit has been submitted or closed. View its review state under Submit & Review.':'These milestones reflect recorded events and proof for this visit.')+'</p>');
    var info=visitPanel('Assignment Details','clipboard-list',
      '<div class="foaw-icl-fields">'+
      '<div class="foaw-icl-field"><span>Assignment</span><strong>'+esc(a.assignment_no||('FW-'+a.id))+'</strong></div>'+
      '<div class="foaw-icl-field"><span>Customer / Site</span><strong>'+esc(a.client_name||a.site_name||'Not provided')+'</strong></div>'+
      '<div class="foaw-icl-field"><span>Work type</span><strong>'+esc(a.work_type_name||'General')+'</strong></div>'+
      '<div class="foaw-icl-field"><span>Field state</span><strong>'+esc(human(life(a).stage||statusOf(a)))+'</strong></div></div>');
    var schedule=visitPanel('Schedule & Destination','calendar-days',
      '<div class="foaw-icl-fields">'+
      '<div class="foaw-icl-field"><span>Scheduled</span><strong>'+esc(a.assignment_date||'Not scheduled')+'</strong></div>'+
      '<div class="foaw-icl-field"><span>Visit window</span><strong>'+esc(timeLabel(a)||'Not set')+'</strong></div>'+
      '<div class="foaw-icl-field"><span>Destination</span><strong>'+esc(destLabel(a))+'</strong></div>'+
      '<div class="foaw-icl-field"><span>Tracking</span><strong>'+esc((a.tracking&&a.tracking.live_status)||'Not recorded')+'</strong></div></div>'+
      '<button type="button" class="foaw-icl-btn foaw-inline-action" data-fo-self-jump="location"><i data-lucide="map-pin"></i> View Location</button>');
    var proof=visitPanel('Proof Snapshot','files',
      '<div class="foaw-big-detail">'+Number(a.proof_count||0)+'<small>file'+(Number(a.proof_count||0)===1?'':'s')+' recorded</small></div>'+
      '<p class="foaw-hint">'+(Number(a.proof_count||0)?'Open Proof & Notes to review or add evidence.':'No proof has been uploaded for this visit yet.')+'</p>'+
      '<button type="button" class="foaw-icl-btn foaw-inline-action" data-fo-self-jump="proof"><i data-lucide="files"></i> Open Proof & Notes</button>',true);
    var events=Array.isArray(a.events)?a.events.slice().reverse():[];
    var activity=events.length?events.slice(0,6).map(function(e){
      return'<div class="foaw-activity-item"><span class="foaw-dot"></span><div><strong>'+esc(human(String(e.event_type||e.title||e.action||'Assignment update')))+'</strong><small>'+esc(e.occurred_at||e.created_at||e.logged_at||'Time not recorded')+'</small></div></div>';
    }).join(''):'<p class="foaw-empty">No recorded work events are available yet.</p>';
    return'<div class="foaw-overview-grid"><div class="foaw-main-column">'+progressPanel+gpsDiagnosticsHtml(a)+
      '<div class="foaw-info-grid">'+info+schedule+'</div>'+
      visitPanel('Work Instructions','notebook-pen','<p class="foaw-prose">'+esc(a.instructions||a.description||a.manager_note||'No work instructions provided.')+'</p>')+
      '</div><aside class="foaw-aside-column">'+proof+
      visitPanel('Recent Activity','activity','<div class="foaw-activity-list">'+activity+'</div>',true)+'</aside></div>';
  }
  function locationTab(a){
    var lat=parseFloat(a.destination_lat),lng=parseFloat(a.destination_lng),has=isFinite(lat)&&isFinite(lng),t=a.tracking||{},tLat=parseFloat(t.last_lat),tLng=parseFloat(t.last_lng),hasTrack=isFinite(tLat)&&isFinite(tLng);
    var travelPoints=employeeRecordedPoints(),completed=isCompleted(a),summary=(state.visitRoute&&state.visitRoute.summary)||{},route=state.visitRoute||{};
    t=Object.assign({},route.session||{},t);hasTrack=hasTrack||travelPoints.length>0;
    var planned=route.planned_route||{};
    var pointCount=travelPoints.length;
    var travelText=pointCount>=2?'Actual recorded journey ('+pointCount+' accepted points)':(pointCount===1?'One recorded route point':(state.visitRouteError?'Route history unavailable':(state.visitRouteLoading?'Loading route…':'No recorded trip route available')));
    var distance=Number(summary.distance_meters);var distanceLabel=isFinite(distance)&&distance>0?formatKmSelf(distance):'Not recorded';
    var plannedReady=Array.isArray(planned.points)&&planned.points.length>=2&&String(planned.type||summary.planned_route_type||'')==='road_route';
    var plannedDist=plannedReady?(formatKmSelf(summary.planned_route_distance_meters||planned.distance_meters)||'Unavailable'):'Unavailable';
    var plannedEta=plannedReady?(formatEtaSelf(summary.planned_route_duration_seconds||planned.duration_seconds)||'Unavailable'):'Unavailable';
    var live=liveGpsFresh()?state.liveGps:null;
    var liveLabel=live?(live.lat.toFixed(5)+', '+live.lng.toFixed(5)+(live.accuracy!=null?' · ±'+Math.round(live.accuracy)+' m':'')):(t.gps_confirmed===true&&t.fresh_gps_lat!=null&&t.fresh_gps_lng!=null?Number(t.fresh_gps_lat).toFixed(5)+', '+Number(t.fresh_gps_lng).toFixed(5)+' · stored GPS':(state.liveGpsError||'Waiting for fresh GPS'));
    var freshness=live?'Fresh browser GPS':(t.gps_confirmed===true?'Recent stored GPS':(hasTrack?'Last tracked (not live)':'No live position'));
    var mapMode=completed?'Recorded travel history':'Destination, live GPS, and routes';
    var mapNote=plannedReady?'Recommended road route comes from the configured routing provider. Recorded journey uses accepted Tracking GPS points only.':(live||hasTrack?'Recommended route is waiting for a configured routing provider or a reliable GPS start.':'Waiting for a reliable stored GPS start. ETA is never invented from straight-line distance.');
    if(summary.gps_sparse)mapNote+=' Recorded route is approximate because GPS updates were limited.';
    if(summary.gps_gap_warning)mapNote+=' Unverified gaps are excluded from recorded distance.';
    var tripRow=function(label,value){return'<div class="foaw-trip-row"><span>'+esc(label)+'</span><strong>'+esc(value||'Not recorded')+'</strong></div>'};
    var checkRow=function(label,value,done){return'<div class="foaw-check-row'+(done?' is-done':'')+'"><span class="foaw-check-symbol"><i data-lucide="'+(done?'check':'circle')+'"></i></span><span><strong>'+esc(label)+'</strong><small>'+esc(value||'Not recorded')+'</small></span></div>'};
    var metric=function(icon,label,value){return'<div class="foaw-movement-metric"><i data-lucide="'+icon+'"></i><span><small>'+esc(label)+'</small><strong>'+esc(String(value))+'</strong></span></div>'};
    var layerMode=state.mapLayerMode||'both';
    var mapHtml='<section class="foaw-location-map-card">'+
      '<header class="foaw-location-map-head"><div><h3>'+esc(completed?'Travel History':'Destination map')+'</h3><p>'+esc(mapMode)+'</p></div>'+
      '<span class="foaw-icl-chip '+(summary.gps_gap_warning||summary.gps_sparse?'amber':(pointCount?'good':'slate'))+'"><i data-lucide="circle"></i> '+(pointCount?pointCount+' point'+(pointCount===1?'':'s')+(summary.gps_gap_warning?' · gaps':''):'No route yet')+'</span></header>'+
      '<div class="foaw-location-map-stage">'+(has?'<div id="foSelfDetailMap" class="foaw-map" style="height:420px;min-height:420px;width:100%"></div>':'<p class="foaw-hint" style="padding:24px">No destination pin has been provided.</p>')+'</div>'+
      '<div class="foaw-map-controls"><button type="button" class="foaw-icl-btn" data-fo-self-map-refresh><i data-lucide="refresh-cw"></i> Refresh map</button><button type="button" class="foaw-icl-btn" data-fo-self-recalc-route><i data-lucide="refresh-cw"></i> Recalculate route</button>'+
      '<button type="button" class="foaw-icl-btn" data-fo-self-nav><i data-lucide="navigation"></i> Open Navigation</button>'+
      '<div class="foaw-map-layer-toggles" role="group">'+
      '<button type="button" class="foaw-icl-chip '+(layerMode==='planned'?'good':'slate')+'" data-fo-self-layer="planned">Recommended</button>'+
      '<button type="button" class="foaw-icl-chip '+(layerMode==='actual'?'good':'slate')+'" data-fo-self-layer="actual">My Journey</button>'+
      '<button type="button" class="foaw-icl-chip '+(layerMode==='both'?'good':'slate')+'" data-fo-self-layer="both">Both</button></div></div>'+
      '<p class="foaw-map-disclaimer" role="status"><i data-lucide="info"></i>'+esc((state.visitRouteError?(state.visitRoute?'Refresh failed. Showing last available evidence. ':'Route data unavailable. Try Refresh map. '):'')+mapNote)+'</p></section>';
    var tripHtml='<section class="foaw-icl-card foaw-location-sidecard"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="route"></i></span><h3>Trip Details</h3></header>'+
      '<div class="foaw-icl-card-body"><div class="foaw-trip-rows">'+
      tripRow('Assigned destination',destLabel(a))+
      tripRow('Destination address',a.destination_address||'Not recorded')+
      tripRow('Tracking status',human(t.live_status||statusOf(a)))+
      tripRow('Current / live GPS',liveLabel)+
      tripRow('GPS freshness',freshness)+
      tripRow('Last tracked update',t.last_seen_at||'Not recorded')+
      tripRow('Recommended distance',plannedDist)+
      tripRow('Recommended ETA',plannedEta)+
      tripRow('Recorded GPS distance',distanceLabel)+
      tripRow('Accepted GPS points',String(pointCount))+
      tripRow('Check-in',life(a).checked_in_at||'Not checked in')+
      tripRow('Recorded journey',travelText)+
      '</div><p class="foaw-sidecard-footnote">Old coordinates are never shown as a live position. Road-matched lines do not prove every road was travelled.</p></div></section>';
    var checkHtml='<section class="foaw-icl-card foaw-location-sidecard"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="map-pin-check"></i></span><h3>Visit Check-in</h3></header>'+
      '<div class="foaw-icl-card-body"><div class="foaw-check-list">'+
      checkRow('Travel started',life(a).travel_started_at||a.tracking_started_at||'',!!(life(a).travel_started_at||a.tracking_started_at))+
      checkRow('Check in',life(a).checked_in_at||'',!!life(a).checked_in_at)+
      checkRow('Work started',life(a).work_started_at||'',!!life(a).work_started_at)+
      '</div><p class="foaw-sidecard-footnote">Field-visit check-in is distinct from HRMS daily attendance.</p></div></section>';
    var movement='<section class="foaw-icl-card foaw-movement-summary"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="activity"></i></span><h3>Movement Summary</h3></header>'+
      '<div class="foaw-icl-card-body"><p class="foaw-hint" style="margin:0 0 10px">Captured GPS evidence for this visit</p><div class="foaw-movement-metrics">'+
      metric('radio-tower','Tracking',t.live_status||'Not recorded')+
      metric('route','Recorded distance',distanceLabel||'Not recorded')+
      metric('map-pin','Accepted points',String(pointCount))+
      metric('clock-3','Last seen',t.last_seen_at||'Not recorded')+
      '</div></div></section>';
    return'<div class="foaw-location-layout"><div class="foaw-location-main">'+gpsDiagnosticsHtml(a)+mapHtml+
      '</div><aside class="foaw-location-side">'+tripHtml+checkHtml+'</aside>'+movement+'</div>';
  }
  function proofNotesWorkspace(a){
    var closed=isCompleted(a);
    var note=state.completionNote||a.employee_notes_draft||a.employee_notes||'';
    var observations=state.siteObservations||a.site_observations||'';
    var issues=state.issueNotes||a.issue_notes||'';
    var followUp=state.followUpNotes||a.follow_up_notes||'';
    var proofs=((state.visitRoute&&state.visitRoute.proofs)||[]);
    var proofCount=proofs.length||Number(a.proof_count||0);
    var gallery=proofs.length?('<div class="foaw-proof-gallery">'+proofs.map(function(p,i){
      var title=p.file_original_name||p.original_name||('Proof '+(i+1));
      var mime=p.file_mime||'';
      var isImage=!!p.is_image||String(mime).indexOf('image/')===0;
      var isPdf=!!p.is_pdf||mime==='application/pdf';
      var thumb=isImage&&p.preview_url?'<img class="foaw-proof-thumb" src="'+esc(p.preview_url)+'" alt="" loading="lazy" onerror="this.style.display=\'none\';if(this.nextElementSibling)this.nextElementSibling.hidden=false"><span class="foaw-proof-icon" hidden><i data-lucide="'+(isPdf?'file-text':'file-warning')+'"></i></span>':'<span class="foaw-proof-icon"><i data-lucide="'+(isPdf?'file-text':'file')+'"></i></span>';
      return'<article class="foaw-proof-card">'+thumb+'<div class="foaw-proof-meta"><strong>'+esc(title)+'</strong><small>'+esc([mime||'file',formatBytesSelf(p.file_size),p.uploaded_at_server||'',p.verification_status||'uploaded'].filter(Boolean).join(' · '))+'</small><div class="foaw-proof-actions">'+
        (p.preview_url?'<button type="button" class="foaw-icl-btn" data-fo-self-proof-preview="'+i+'"><i data-lucide="eye"></i> Preview</button>':'')+
        (p.download_url?'<a class="foaw-icl-btn" href="'+esc(p.download_url+(p.download_url.indexOf('?')>=0?'&':'?')+'inline=0')+'" target="_blank" rel="noopener"><i data-lucide="download"></i> Download</a>':'')+
        '</div></div></article>';
    }).join('')+'</div>'):(proofCount?'<div class="foaw-file-row"><i data-lucide="file-check-2"></i><div><strong>'+proofCount+' file'+(proofCount===1?'':'s')+' linked</strong><small>Open Location then return, or upload more evidence</small></div></div>':'<p class="foaw-empty">No evidence has been attached yet.</p>');
    var notesState=a.employee_notes_state||(closed?'submitted':(state.notesSavedAt||a.employee_notes_saved_at?'draft':''));
    return'<div class="foaw-evidence-grid"><div>'+visitPanel('Evidence & Photos','images',
      '<p class="foaw-hint">'+proofCount+' proof file'+(proofCount===1?'':'s')+' recorded. '+(a.proof_required?'Evidence is required before visit completion.':'Upload relevant site photos or documents during the visit.')+'</p>'+
      gallery+
      (!closed?'<button type="button" class="foaw-icl-btn primary foaw-inline-action" data-fo-self-proof><i data-lucide="camera"></i> Upload Proof</button>':'<p class="foaw-hint">This visit is submitted or closed.</p>'))+
      '<div class="foaw-proof-preview-host" data-fo-self-proof-preview-host hidden></div></div><aside>'+
      visitPanel('Field Notes','notebook-pen',
        '<label class="fo-self-field"><span>Work summary</span><textarea class="fo-self-textarea" data-fo-self-notes maxlength="2000" '+(closed?'readonly':'')+' placeholder="What was completed at the site?">'+esc(note)+'</textarea></label>'+
        '<label class="fo-self-field"><span>Site observations</span><textarea class="fo-self-textarea" data-fo-self-observations maxlength="2000" '+(closed?'readonly':'')+' placeholder="What did you observe on site?">'+esc(observations)+'</textarea></label>'+
        '<label class="fo-self-field"><span>Problems encountered</span><textarea class="fo-self-textarea" data-fo-self-issues maxlength="2000" '+(closed?'readonly':'')+' placeholder="Optional issues">'+esc(issues)+'</textarea></label>'+
        '<label class="fo-self-field"><span>Actions / follow-up</span><textarea class="fo-self-textarea" data-fo-self-followup maxlength="2000" '+(closed?'readonly':'')+' placeholder="Optional follow-up">'+esc(followUp)+'</textarea></label>'+
        (!closed?'<div class="foaw-notes-actions"><button type="button" class="foaw-icl-btn primary" data-fo-self-save-notes><i data-lucide="save"></i> Save Draft</button><span class="foaw-hint" data-fo-self-notes-status>'+esc(state.notesSavedAt||a.employee_notes_saved_at?('Last saved: '+(state.notesSavedAt||a.employee_notes_saved_at)+' · '+(notesState||'draft')):'Draft not saved yet')+'</span></div>':'<p class="foaw-hint">Submitted notes are locked for review.</p>'),true)+
      visitPanel('Proof Requirements','clipboard-check',
        '<div class="foaw-data-rows"><div><span>Required</span><strong>'+(Number(a.proof_required||0)===1?'Yes':'As defined by policy')+'</strong></div><div><span>Recorded</span><strong>'+proofCount+'</strong></div><div><span>Notes state</span><strong>'+esc(human(notesState||'—'))+'</strong></div><div><span>Review state</span><strong>'+esc(human(a.work_evidence_status||statusOf(a)))+'</strong></div></div>',true)+
      '</aside></div>';
  }
  function reviewWorkspace(a){
    var st=statusOf(a),closed=isCompleted(a),canFinish=!!life(a).work_started_at&&!closed;
    var note=state.completionNote||a.employee_notes_draft||a.employee_notes||'';
    var proofCount=Number((((state.visitRoute||{}).summary||{}).proof_count)!=null?state.visitRoute.summary.proof_count:a.proof_count||0);
    var checks=[
      {l:'Travel started',ok:!!(life(a).travel_started_at||a.tracking_started_at)},
      {l:'Checked in',ok:!!life(a).checked_in_at},
      {l:'Work started',ok:!!life(a).work_started_at},
      {l:'Proof uploaded',ok:proofCount>0||Number(a.proof_required||0)!==1},
      {l:'Notes provided',ok:!!note}
    ];
    var ready=checks.every(function(c){return c.ok});
    var checklist='<div class="foaw-ready-list">'+checks.map(function(c){return'<div class="foaw-ready-row'+(c.ok?' is-done':'')+'"><i data-lucide="'+(c.ok?'check-circle-2':'circle')+'"></i><span><strong>'+esc(c.l)+'</strong></span></div>'}).join('')+'</div>';
    var summary=visitPanel('Submit for Review','clipboard-check',
      '<div class="foaw-data-rows"><div><span>Review / assignment status</span><strong>'+esc(human(st))+'</strong></div><div><span>Proof files</span><strong>'+esc(String(proofCount))+'</strong></div><div><span>Proof required</span><strong>'+(a.proof_required?'Yes':'Per policy')+'</strong></div><div><span>Work summary</span><strong>'+(note?'Provided':'Not provided')+'</strong></div></div>'+
      '<p class="foaw-hint">Completion readiness</p>'+checklist+
      (closed?'<p class="foaw-hint">Your visit has been submitted or closed. Manager decisions are reflected in the assignment status.</p>':canFinish?(ready?'<p class="foaw-hint">Ready to submit. Complete Visit saves notes and stops tracking only after server acceptance.</p><button type="button" class="foaw-icl-btn primary foaw-inline-action" data-fo-self-finish><i data-lucide="check-circle-2"></i> Complete Visit & Submit</button>':'<p class="foaw-hint">Resolve the checklist items before completing this visit.</p><button type="button" class="foaw-icl-btn primary foaw-inline-action" data-fo-self-finish '+(ready?'':'disabled')+'><i data-lucide="check-circle-2"></i> Complete Visit & Submit</button>'):'<p class="foaw-hint">Check in and start work before submitting this assignment.</p>'));
    var feedback=visitPanel('Review Feedback & History','message-square-text',
      '<div class="foaw-data-rows"><div><span>Status</span><strong>'+esc(human(st))+'</strong></div><div><span>Manager notes</span><strong>'+esc(a.review_notes||a.manager_notes||'None yet')+'</strong></div><div><span>Last updated</span><strong>'+esc(a.updated_at||'Not recorded')+'</strong></div></div>'+actionHistoryHtml(a));
    return'<div class="foaw-review-grid"><div>'+summary+'</div><div>'+feedback+'</div></div>';
  }
  function kv(l,v){return'<div class="fo-self-kv-row"><span>'+esc(l)+'</span><strong>'+esc(v==null||v===''?'—':v)+'</strong></div>'}
  function money(v){if(v==null||v==='')return'—';return'₹'+Number(v).toLocaleString()}
  function bindDetailActions(a,inline){
    var back=shell.querySelector('[data-fo-self-back]');
    if(back)back.onclick=function(){closeDrawer()};
    shell.querySelectorAll('[data-fo-self-dtab]').forEach(function(b){b.onclick=function(){var draft=shell.querySelector('[data-fo-self-completion-notes]')||shell.querySelector('[data-fo-self-notes]');if(draft)state.completionNote=draft.value;state.detailTab=b.getAttribute('data-fo-self-dtab');if(state.detailTab==='location')loadEmployeeRoute(Number(a.id));if(inline){var slot=shell.querySelector('[data-fo-self-detail-slot]');if(slot){slot.innerHTML=selectedDetailInner(a,true);bindDetailActions(a,true);icons()}else render()}else render()}});
    shell.querySelectorAll('[data-fo-self-jump]').forEach(function(b){b.onclick=function(){state.detailTab=b.getAttribute('data-fo-self-jump');if(state.detailTab==='location')loadEmployeeRoute(Number(a.id));render()}});
    var noteDraft=shell.querySelector('[data-fo-self-notes]');if(noteDraft)noteDraft.oninput=function(){state.completionNote=noteDraft.value};
    var obs=shell.querySelector('[data-fo-self-observations]');if(obs)obs.oninput=function(){state.siteObservations=obs.value};
    var iss=shell.querySelector('[data-fo-self-issues]');if(iss)iss.oninput=function(){state.issueNotes=iss.value};
    var fol=shell.querySelector('[data-fo-self-followup]');if(fol)fol.oninput=function(){state.followUpNotes=fol.value};
    var saveNotes=shell.querySelector('[data-fo-self-save-notes]');
    if(saveNotes)saveNotes.onclick=function(){saveNotesDraft(Number(a.id))};
    var tr=shell.querySelector('[data-fo-self-travel]');if(tr)tr.onclick=function(){startTravel(Number(a.id))};
    var resume=shell.querySelector('[data-fo-self-resume]');if(resume)resume.onclick=function(){resumeVisit(a)};
    shell.querySelectorAll('[data-fo-self-retry-gps]').forEach(function(btn){btn.onclick=function(){retryGpsCollection(a)}});
    shell.querySelectorAll('[data-fo-self-refresh-gps]').forEach(function(btn){btn.onclick=function(){if(btn.disabled)return;btn.disabled=true;refreshGpsStatus(a).then(function(){if(state.detailTab==='location'&&Number(state.selectedId)===Number(a.id))loadEmployeeRoute(Number(a.id),true)}).finally(function(){if(btn.isConnected)btn.disabled=false})}});
    var ci=shell.querySelector('[data-fo-self-checkin]');if(ci)ci.onclick=function(){checkInAndStartWork(Number(a.id))};
    var c=shell.querySelector('[data-fo-self-complete]');if(c)c.onclick=function(){completeWork(Number(a.id))};
    var finish=shell.querySelector('[data-fo-self-finish]');if(finish)finish.onclick=function(){state.showCompletion=true;state.detailTab='review';render()};
    var completion=shell.querySelector('[data-fo-self-completion-form]');if(completion)completion.onsubmit=function(ev){ev.preventDefault();completeWork(Number(a.id))};
    var cancel=shell.querySelector('[data-fo-self-completion-cancel]');if(cancel)cancel.onclick=function(){state.showCompletion=false;render()};
    var p=shell.querySelector('[data-fo-self-proof]');if(p)p.onclick=function(){uploadProof(Number(a.id))};
    shell.querySelectorAll('[data-fo-self-nav]').forEach(function(n){n.onclick=function(){
      var lat=parseFloat(a.destination_lat),lng=parseFloat(a.destination_lng);
      if(!(isFinite(lat)&&isFinite(lng))){toast('Destination coordinates are not available.',true);return}
      var origin='';
      if(liveGpsFresh()&&state.liveGps)origin=state.liveGps.lat+','+state.liveGps.lng;
      var url='https://www.google.com/maps/dir/?api=1&destination='+encodeURIComponent(lat+','+lng)+(origin?'&origin='+encodeURIComponent(origin):'');
      window.open(url,'_blank');
    }});
    shell.querySelectorAll('[data-fo-self-map-refresh]').forEach(function(refresh){refresh.onclick=function(){refreshEmployeeMap(a,refresh)}});
    var recalc=shell.querySelector('[data-fo-self-recalc-route]');
    if(recalc)recalc.onclick=function(){if(!externalCollection())requestLiveGps(true);state.mapPreserveView=!!state.detailMap;loadEmployeeRoute(Number(a.id),true);toast('Refreshing recommended route from available location data.')};
    shell.querySelectorAll('[data-fo-self-layer]').forEach(function(btn){
      btn.onclick=function(){state.mapLayerMode=btn.getAttribute('data-fo-self-layer')||'both';state.mapPreserveView=true;render()};
    });
    bindSelfProofPreview();
    if(state.detailTab==='location'){
      renderSelfLocationMap(a);
    }
    if(state.detailTab==='proof'||state.detailTab==='review'){
      if(!state.visitRoute||state.visitRouteId!==Number(a.id))loadEmployeeRoute(Number(a.id),true);
    }
  }

  function saveNotesDraft(assignmentId){
    if(!ep.saveNotes){toast('Notes save endpoint is not configured.',true);return}
    if(state.busy)return;
    var noteEl=shell.querySelector('[data-fo-self-notes]');
    var obsEl=shell.querySelector('[data-fo-self-observations]');
    var issEl=shell.querySelector('[data-fo-self-issues]');
    var folEl=shell.querySelector('[data-fo-self-followup]');
    state.completionNote=noteEl?noteEl.value:'';
    state.siteObservations=obsEl?obsEl.value:'';
    state.issueNotes=issEl?issEl.value:'';
    state.followUpNotes=folEl?folEl.value:'';
    state.busy=true;
    var btn=shell.querySelector('[data-fo-self-save-notes]');if(btn)btn.disabled=true;
    req(ep.saveNotes,{method:'POST',body:{
      assignment_id:assignmentId,
      work_date:localDateOnly(),
      employee_notes:state.completionNote,
      site_observations:state.siteObservations,
      issue_notes:state.issueNotes,
      follow_up_notes:state.followUpNotes
    }}).then(function(res){
      state.notesSavedAt=(res&&res.employee_notes_saved_at)||mysqlNow();
      toast((res&&res.message)||'Notes draft saved.');
      var status=shell.querySelector('[data-fo-self-notes-status]');
      if(status)status.textContent='Last saved: '+state.notesSavedAt+' · draft';
    }).catch(function(e){toast(e.message||'Unable to save notes.',true)})
    .finally(function(){state.busy=false;if(btn&&btn.isConnected)btn.disabled=false});
  }

  function bindSelfProofPreview(){
    var proofs=((state.visitRoute&&state.visitRoute.proofs)||[]);
    var host=shell.querySelector('[data-fo-self-proof-preview-host]');
    if(!host)return;
    var current=0;
    function close(){host.hidden=true;host.innerHTML='';document.removeEventListener('keydown',onKey)}
    function onKey(ev){if(ev.key==='Escape')close();if(ev.key==='ArrowRight')open(current+1);if(ev.key==='ArrowLeft')open(current-1)}
    function open(index){
      if(!proofs.length)return;
      current=(index+proofs.length)%proofs.length;
      var proof=proofs[current];
      var url=proof.preview_url||proof.download_url||'';
      var title=proof.file_original_name||('Proof '+(current+1));
      var isImage=!!proof.is_image||String(proof.file_mime||'').indexOf('image/')===0;
      var isPdf=!!proof.is_pdf||proof.file_mime==='application/pdf';
      var body=!url?'<p class="foaw-hint">Preview unavailable.</p>':(isImage?'<img class="foaw-proof-preview-media" src="'+esc(url)+'" alt="'+esc(title)+'">':(isPdf?'<iframe class="foaw-proof-preview-frame" src="'+esc(url)+'" title="'+esc(title)+'"></iframe>':'<a class="foaw-icl-btn primary" href="'+esc(url)+'" target="_blank" rel="noopener">Download</a>'));
      host.hidden=false;
      host.innerHTML='<div class="foaw-proof-modal" role="dialog" aria-modal="true"><div class="foaw-proof-modal-card"><header><strong>'+esc(title)+'</strong><button type="button" class="foaw-icl-btn" data-fo-self-proof-close><i data-lucide="x"></i></button></header><div class="foaw-proof-modal-body">'+body+'</div><footer><button type="button" class="foaw-icl-btn" data-fo-self-proof-prev>Previous</button><span>'+(current+1)+' / '+proofs.length+'</span><button type="button" class="foaw-icl-btn" data-fo-self-proof-next>Next</button></footer></div></div>';
      var closeBtn=host.querySelector('[data-fo-self-proof-close]');if(closeBtn)closeBtn.onclick=close;
      var prev=host.querySelector('[data-fo-self-proof-prev]');if(prev)prev.onclick=function(){open(current-1)};
      var next=host.querySelector('[data-fo-self-proof-next]');if(next)next.onclick=function(){open(current+1)};
      document.addEventListener('keydown',onKey);icons();
    }
    shell.querySelectorAll('[data-fo-self-proof-preview]').forEach(function(btn){
      btn.onclick=function(){open(parseInt(btn.getAttribute('data-fo-self-proof-preview'),10)||0)};
    });
  }

  function renderSelfLocationMap(a){
    var lat=parseFloat(a.destination_lat),lng=parseFloat(a.destination_lng);
    var el=document.getElementById('foSelfDetailMap');
    if(!(el&&window.L&&isFinite(lat)&&isFinite(lng)))return;
    var prevCenter=null,prevZoom=null;
    if(state.detailMap&&state.mapPreserveView){
      try{prevCenter=state.detailMap.getCenter();prevZoom=state.detailMap.getZoom()}catch(e){}
    }
    if(state.detailMap){try{state.detailMap.remove()}catch(e){}}
    var m=L.map(el).setView([lat,lng],14);state.detailMap=m;
    m.on('dragstart zoomstart',function(){state.mapPreserveView=true});
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(m);
    var plannedGroup=L.layerGroup();
    var actualGroup=L.layerGroup();
    var bounds=[[lat,lng]];
    var routeColor=getComputedStyle(root).getPropertyValue('--fos-blue').trim()||getComputedStyle(root).getPropertyValue('--ems-primary').trim()||'#2563eb';
    L.circleMarker([lat,lng],{radius:8,color:'#d97706',weight:3,fillColor:'#f59e0b',fillOpacity:.95}).addTo(m).bindPopup('Assigned destination');
    var route=state.visitRoute||{};
    var source=route.source||{};
    var sLat=Number(source.lat!=null?source.lat:source.latitude),sLng=Number(source.lng!=null?source.lng:source.longitude);
    if(isFinite(sLat)&&isFinite(sLng)){L.circleMarker([sLat,sLng],{radius:7,color:'#0f766e',fillColor:'#14b8a6',fillOpacity:.95}).addTo(actualGroup).bindPopup(esc(source.label||'Journey start'));bounds.push([sLat,sLng])}
    var planned=route.planned_route||{};
    var plannedPts=[];
    if(Array.isArray(planned.points)){
      planned.points.forEach(function(p){
        var x=Number(p.lat!=null?p.lat:p.latitude),y=Number(p.lng!=null?p.lng:p.longitude);
        if(isFinite(x)&&isFinite(y)){plannedPts.push([x,y]);bounds.push([x,y])}
      });
    }
    if(plannedPts.length>=2&&String(planned.type||'')==='road_route'){
      L.polyline(plannedPts,{color:'#94a3b8',weight:6,opacity:.35}).addTo(plannedGroup);
      L.polyline(plannedPts,{color:'#0ea5e9',weight:4,opacity:.9,dashArray:'8 6'}).addTo(plannedGroup);
    }
    var pts=employeeRecordedPoints();
    if(pts.length>=2){var segments=[],part=[];((route.actual_route||{}).points||[]).forEach(function(p){if(p.route_break_before&&part.length){segments.push(part);part=[]}var x=Number(p.lat!=null?p.lat:p.latitude),y=Number(p.lng!=null?p.lng:p.longitude);if(isFinite(x)&&isFinite(y))part.push([x,y])});if(part.length)segments.push(part);L.polyline(segments.filter(function(seg){return seg.length>=2}),{color:routeColor,weight:4,opacity:.9}).addTo(actualGroup);bounds=bounds.concat(pts)}
    if(pts.length){
      L.circleMarker(pts[0],{radius:6,color:routeColor}).addTo(actualGroup).bindPopup('First recorded point');
      L.circleMarker(pts[pts.length-1],{radius:7,color:routeColor}).addTo(actualGroup).bindPopup('Latest recorded point');
      bounds.push(pts[pts.length-1]);
    }else{
      var t=a.tracking||{},x=parseFloat(t.last_lat),y=parseFloat(t.last_lng);
      if(isFinite(x)&&isFinite(y)){L.circleMarker([x,y],{radius:7,color:'#64748b'}).addTo(actualGroup).bindPopup('Last tracked position (not live)');bounds.push([x,y])}
    }
    var snapshot=a.tracking||{};
    if(externalCollection()&&snapshot.gps_confirmed===true&&snapshot.fresh_gps_lat!=null&&snapshot.fresh_gps_lng!=null){
      var recent=[Number(snapshot.fresh_gps_lat),Number(snapshot.fresh_gps_lng)];
      if(recent.every(isFinite)){L.circleMarker(recent,{radius:9,color:'#166534',fillColor:'#22c55e',fillOpacity:.95}).addTo(actualGroup).bindPopup('Recent stored GPS');bounds.push(recent);}
    }
    if(!externalCollection()&&liveGpsFresh()&&state.liveGps){
      var live=[state.liveGps.lat,state.liveGps.lng];
      state.liveMarker=L.circleMarker(live,{radius:9,color:'#166534',fillColor:'#22c55e',fillOpacity:.95}).addTo(m).bindPopup('Current GPS · fresh');
      bounds.push(live);
    }
    var mode=state.mapLayerMode||'both';
    if(mode!=='actual')plannedGroup.addTo(m);
    if(mode!=='planned')actualGroup.addTo(m);
    try{
      if(state.mapPreserveView&&prevCenter)m.setView(prevCenter,prevZoom||14);
      else if(bounds.length>1)m.fitBounds(bounds,{padding:[30,30],maxZoom:15});
    }catch(e){}
    function fitMap(){try{m.invalidateSize()}catch(e){}}
    if(window.requestAnimationFrame)requestAnimationFrame(fitMap);
    setTimeout(fitMap,60);
    setTimeout(fitMap,280);
  }

  function workspaceScope(){
    var params=new URLSearchParams(window.location.search||'');
    var brand=params.get('brand_id')||params.get('hrms_brand_id')||'';
    var branch=params.get('branch_id')||'';
    var scope={};
    if(brand)scope.brand_id=brand;
    if(branch)scope.branch_id=branch;
    return scope;
  }
  function createTrackingClient(assignmentId){
    if(!window.ERPTrackingClient||typeof window.ERPTrackingClient.create!=='function')return null;
    return window.ERPTrackingClient.create({
      independentCollection:true,
      foregroundRecovery:true,
      csrf:function(){var c=boot.csrf||{};return {hash:readCsrfCookie(c.cookieName)||c.hash||'',headerName:c.headerName,tokenName:c.tokenName};},
      externalCollection:externalCollection(),
      authorizeEndpoint:ep.trackingAuthorize,
      startEndpoint:ep.trackingStart,
      stopEndpoint:ep.trackingStop,
      locationEndpoint:ep.trackingLocation,
      batchEndpoint:ep.trackingBatch,
      heartbeatEndpoint:ep.trackingHeartbeat,
      reference:Object.assign({source_module:'hrms',purpose:'field_work',reference_type:'hrms_field_assignment',reference_id:String(assignmentId)},workspaceScope()),
      onLog:function(){},
      onStatus:function(status,data){
        if(status==='session_inactive'){
          if(state.activeClient&&Number(state.activeClient.state.sessionId||0)===0)state.activeClient=null;
          state.lastGpsError='Tracking session is no longer active.';
          toast('Tracking interrupted. Open the visit to restart tracking.',true);
          reload();
          return;
        }
        if(status==='gps_synced'){state.lastGpsError='';return;}
        if(status==='location_synced'||status==='location_snapshot'){
          if(data&&data.validation&&data.validation.status!=='valid')state.lastGpsError='Location stored, but accuracy is insufficient for live GPS.';
          else if(data&&data.validation&&data.validation.status==='valid')state.lastGpsError='';
          return;
        }
        var human=humanizeTrackingStatus(status,data);
        if(!human)return;
        state.lastGpsError=human;
        if(state._gpsUserAction)toast(human,true);
      },
      onLocation:function(){}
    });
  }
  function sessionStatusUrl(sessionId){
    if(!ep.trackingStart)throw new Error('Tracking session verification is not configured.');
    var url=new URL(ep.trackingStart,window.location.href);
    url.searchParams.set('action','show');
    url.searchParams.set('session_id',String(sessionId));
    return url.toString();
  }
  async function readSessionForAssignment(assignmentId,sessionId){
    if(!(sessionId>0))throw new Error('Tracking session ID is missing.');
    var data=await req(sessionStatusUrl(sessionId)),session=data&&data.session;
    if(!session||Number(session.id)!==Number(sessionId)||
       String(session.source_module||'')!=='hrms'||
       String(session.reference_type||'')!=='hrms_field_assignment'||
       String(session.reference_id||'')!==String(assignmentId)){
      throw new Error('Tracking session does not match this visit.');
    }
    return session;
  }
  async function verifySessionForAssignment(assignmentId,sessionId){
    var session=await readSessionForAssignment(assignmentId,sessionId),status=String(session.status||'').toLowerCase();
    if(status!=='active')throw new Error(status==='paused'?'Tracking is paused. Use Resume Tracking.':isTerminalTracking(status)?'Tracking interrupted. Use Restart Tracking.':'Tracking status unavailable. Retry the connection.');
    return session;
  }
  function stopPreviousClient(){
    if(state.activeClient&&typeof state.activeClient.dispose==='function')state.activeClient.dispose();else if(state.activeClient&&typeof state.activeClient.stopGps==='function')state.activeClient.stopGps();
    state.activeClient=null;
  }
  function startTravel(assignmentId){
    if(state.busy)return Promise.resolve(null);
    if(!ep.startTravel){toast('Start Visit is not configured.',true);return Promise.resolve(null)}
    state.busy=true;
    var btn=shell.querySelector('[data-fo-self-travel]');if(btn)btn.disabled=true;
    return req(ep.startTravel,{method:'POST',body:{assignment_id:assignmentId,work_date:localDateOnly()}}).then(function(data){
      if(data&&data.recovered&&data.session_id){
        var recovered=data.assignment||{id:assignmentId,tracking_session_id:data.session_id};
        return resumeExistingTracking(recovered).then(function(resumed){
          if(!resumed||!resumed.client)throw new Error('Tracking session could not be recovered.');
          if(externalCollection())toast('Visit session recovered. Waiting for stored GPS.');
          else if(resumed.confirm&&resumed.confirm.success)toast('Visit session recovered. GPS uploaded and stored.');
          else toast((resumed.confirm&&resumed.confirm.message)||'Visit session recovered. GPS not confirmed — use Retry browser GPS.',true);
        }).then(function(){return reload()}).then(function(){return openDetail(assignmentId)});
      }
      return startTrackingSecure(assignmentId)
    }).catch(function(e){toast(e.message||'Unable to start visit.',true);return openDetail(assignmentId)}).finally(function(){
      state.busy=false;
      if(btn&&btn.isConnected)btn.disabled=false;
    })
  }
  function startTrackingSecure(assignmentId){
    var created=0,linked=false,reused=false;
    stopPreviousClient();
    var client=createTrackingClient(assignmentId);
    if(!client)return Promise.reject(new Error('Tracking client is not loaded.'));
    state.activeClient=client;
    return client.startSession(Object.assign({source_module:'hrms',purpose:'field_work',reference_type:'hrms_field_assignment',reference_id:String(assignmentId)},workspaceScope()),{startGps:false}).then(function(result){
      var data=(result&&result.data)||{};
      reused=!!data.reused;
      created=parseInt(data.session_id||(data.session&&data.session.id)||client.state.sessionId||0,10);
      if(!created)throw new Error('Tracking session missing id.');
      return req(ep.linkTrackingSecure,{method:'POST',body:{assignment_id:assignmentId,tracking_session_id:created,tracking_session_no:data.session_no||'',tracking_started_at:data.started_at||mysqlNow(),travel_started_at:data.started_at||mysqlNow(),lifecycle_stage:'travelling',work_date:localDateOnly()}})
    }).then(function(){
      linked=true;
      return verifySessionForAssignment(assignmentId,created);
    }).then(function(){
      if(state.activeClient!==client)throw new Error('Tracking client was replaced.');
      if(externalCollection()){
        toast('Visit started. Waiting for GPS from the native collector. Check app location permissions if no points arrive.');
        return;
      }
      return confirmBrowserGps(client,{id:assignmentId},{userAction:true,refreshMap:false}).then(function(confirm){
        if(confirm&&confirm.success)toast('Visit started. First GPS location was stored.');
        else if(confirm&&confirm.queued)toast(confirm.message||'Visit started. GPS is queued offline.',true);
        else toast((confirm&&confirm.message)||'Visit started. GPS was not confirmed — use Retry browser GPS.',true);
      });
    }).then(function(){state.visitRoute=null;state.visitRouteId=0;return reload()}).then(function(){return openDetail(assignmentId)}).catch(function(e){
      // Do not stop a session after a successful HRMS link: the visit is now
      // owned by HRMS, and a transient GPS failure must not close it.
      if(!linked&&created&&!reused&&ep.trackingStop){
        return req(ep.trackingStop,{method:'POST',body:{session_id:created}}).catch(function(){return null}).then(function(){
          if(typeof client.releaseNative==='function')client.releaseNative(created);
          stopPreviousClient();throw e;
        });
      }
      if(!linked)stopPreviousClient();
      throw e;
    })
  }
  async function recoverTracking(a, startGps){
    var id=Number(a&&(a.id||a.assignment_id)||0),sid=Number(a&&(a.tracking_session_id||a.session_id)||0);
    if(!id||!sid)return null;
    await verifySessionForAssignment(id,sid);
    if(state.activeClient&&state.activeClient.state&&Number(state.activeClient.state.sessionId)===sid&&state.activeClient.state.active){
      if(startGps&&typeof state.activeClient.startGps==='function')state.activeClient.startGps();
      return state.activeClient;
    }
    stopPreviousClient();
    var client=createTrackingClient(id);
    if(!client)throw new Error('Tracking client is not loaded.');
    if(!client.attachSession(sid,true))throw new Error('Tracking session could not be attached.');
    state.activeClient=client;
    if(startGps&&typeof client.startGps==='function')client.startGps();
    return client;
  }
  async function resumeExistingTracking(a){
    var id=Number(a.id||a.assignment_id||0),sid=Number(a.tracking_session_id||a.session_id||0);
    var session=await readSessionForAssignment(id,sid);
    if(String(session.status||'').toLowerCase()==='paused'){
      var url=new URL(sessionStatusUrl(sid));url.searchParams.set('action','resume');
      await req(url.toString(),{method:'POST',body:{session_id:sid}});
    }
    var client=await recoverTracking(a,!externalCollection());
    if(!client)throw new Error('Tracking could not be attached.');
    // Native app: re-send the session to the native collector on continue / resume.
    if(externalCollection()&&typeof client.nativeSignal==='function')client.nativeSignal(true);
    var confirm=null,nativeResult=null;
    if(!externalCollection()){
      confirm=await confirmBrowserGps(client,a,{userAction:true,refreshMap:false});
    }
    return {client:client,confirm:confirm,nativeResult:nativeResult};
  }
  async function resumeVisit(a){
    if(state.busy)return;
    state.busy=true;
    var id=Number(a.id),sid=Number(a.tracking_session_id||0),restart=false;
    var btn=shell.querySelector('[data-fo-self-resume]');if(btn)btn.disabled=true;
    try{
      var session=await readSessionForAssignment(id,sid),status=String(session.status||'').toLowerCase();
      if(isTerminalTracking(status)){
        // A connection retry must not silently create a session. First show the confirmed restart action.
        if(isTerminalTracking(visitTrackingStatus(a)))restart=true;
        else toast('Tracking interrupted. Select Restart Tracking to continue.');
      }else if(status==='active'||status==='paused'){
        var resumed=await resumeExistingTracking(a);
        if(externalCollection())toast('Visit continued. Waiting for stored GPS.');
        else if(resumed.confirm&&resumed.confirm.success)toast('Visit continued. GPS uploaded and stored.');
        else if(resumed.confirm&&resumed.confirm.queued)toast(resumed.confirm.message||'Visit continued. GPS is queued offline.',true);
        else toast((resumed.confirm&&resumed.confirm.message)||'Visit session verified. GPS was not confirmed — use Retry browser GPS.',true);
      }else throw new Error('Tracking status unavailable. Retry the connection.');
      if(!restart)await openDetail(id);
    }catch(e){toast(e.message||'Unable to verify this visit. Retry the connection.',true);await openDetail(id)}
    finally{state.busy=false;if(btn&&btn.isConnected)btn.disabled=false}
    if(restart)return startTravel(id);
  }
  async function retryGpsCollection(a){
    if(state.busy||externalCollection())return;
    state.busy=true;
    try{
      var client=await recoverTracking(a,true);
      if(!client)throw new Error('Tracking session unavailable.');
      var confirm=await confirmBrowserGps(client,a,{userAction:true,refreshMap:true});
      if(confirm.success)toast('GPS uploaded and stored. Map refreshed.');
      else if(confirm.queued)toast(confirm.message||'GPS queued offline. Open Refresh Tracking Data after you are online.',true);
      else toast(confirm.message||'Browser GPS retry failed.',true);
      if(state.view==='detail')render();
    }catch(e){toast(e.message||'Unable to retry browser GPS.',true)}
    finally{state.busy=false}
  }
  var gpsStatusPending=null;
  async function refreshGpsStatus(a,quiet){
    var id=Number(a&&a.id||0);
    if(!id||!ep.assignmentDetail||gpsStatusPending)return false;
    var task=req(ep.assignmentDetail+'?assignment_id='+encodeURIComponent(id));gpsStatusPending=task;
    try{
      var result=await task;
      if(!root.isConnected||state.view!=='detail'||Number(state.selectedId)!==id)return false;
      var updated=result.assignment||result;
      if(Number(updated.id)!==id)throw new Error('Assignment response did not match.');
      // Only replace the tracking snapshot; never overwrite in-progress notes/forms.
      if(!state.detail||Number(state.detail.id)!==id)return false;
      if(state.busy&&!quiet && Number(state.detail.tracking_session_id)!==Number(updated.tracking_session_id))return false;
      if(quiet&&state.busy)return false;
      if(Number(state.detail.tracking_session_id)!==Number(updated.tracking_session_id)){state.visitRoute=null;state.visitRouteId=0;}
      state.detail=Object.assign({},state.detail,{tracking:updated.tracking||{},tracking_session_id:updated.tracking_session_id});
      if(state.detailTab==='overview'||state.detailTab==='location'){
        if(state.detailTab==='location')state.mapPreserveView=!!state.detailMap;
        render();
      }
      if(!quiet)toast(diagFromAssignment(state.detail).gps_confirmed?'Recent valid GPS received.':'Tracking data refreshed. No recent valid GPS confirmed.');
      return true;
    }catch(e){if(root.isConnected&&state.view==='detail'&&Number(state.selectedId)===id&&state.detail&&Number(state.detail.id)===id){state.detail.tracking=Object.assign({},state.detail.tracking||{},{gps_confirmed:false,gps_fresh:false,diagnostic_phase:'tracking_data_unavailable',diagnostic_label:'Unable to refresh stored GPS status'});if(!state.showCompletion&&(state.detailTab==='overview'||state.detailTab==='location')){state.mapPreserveView=!!state.detailMap;render();}}if(!quiet)toast(e.message||'Unable to refresh Tracking data.',true);return false;}
    finally{if(gpsStatusPending===task)gpsStatusPending=null;}
  }
  // Check-in is idempotent server-side: if the second call fails, this same
  // button can retry Start Work without creating a second check-in milestone.
  async function checkInAndStartWork(assignmentId){
    if(state.busy)return;
    if(!ep.checkIn||!ep.startWork){toast('Check-in or work-start endpoint is not configured.',true);return}
    state.busy=true;
    var btn=shell.querySelector('[data-fo-self-checkin]');if(btn)btn.disabled=true;
    try{
      var a=state.detail||byId(assignmentId)||{};
      await verifySessionForAssignment(assignmentId,Number(a.tracking_session_id||0));
      if(!life(a).checked_in_at){
        var client=await recoverTracking(a,!externalCollection());
        if(!client)throw new Error('No active tracking session. Start Visit before checking in.');
        if(!externalCollection()&&!client.browserBlocked()){
          var gpsConfirm=await confirmBrowserGps(client,a,{userAction:true,refreshMap:false});
          if(!gpsConfirm.success&&!(gpsConfirm.result&&gpsConfirm.result.native)){
            throw new Error(gpsConfirm.message||'A recent real GPS location is required. Enable GPS and try again.');
          }
        }
        // Independent mobile collector supplies GPS. Server verifies recent stored GPS and geofence.
        await req(ep.checkIn,{method:'POST',body:{assignment_id:assignmentId,work_date:localDateOnly()}});
      }
      await req(ep.startWork,{method:'POST',body:{assignment_id:assignmentId,work_date:localDateOnly()}});
      state.showCompletion=false;
      toast('Checked in. Your work session is now in progress.');
      await reload();
      await openDetail(assignmentId);
    }catch(e){toast(e.message||'Could not check in and start work. Retry to resume.',true);await openDetail(assignmentId)}
    finally{state.busy=false;if(btn&&btn.isConnected)btn.disabled=false}
  }
  async function completeWork(assignmentId){
    if(state.busy)return;
    var a=state.detail||byId(assignmentId)||{};
    var noteEl=shell.querySelector('[data-fo-self-completion-notes]')||shell.querySelector('[data-fo-self-notes]');
    var notes=noteEl?noteEl.value.trim():(state.completionNote||'');
    var obsEl=shell.querySelector('[data-fo-self-observations]');
    var issEl=shell.querySelector('[data-fo-self-issues]');
    var folEl=shell.querySelector('[data-fo-self-followup]');
    state.completionNote=notes;
    state.siteObservations=obsEl?obsEl.value.trim():(state.siteObservations||'');
    state.issueNotes=issEl?issEl.value.trim():(state.issueNotes||'');
    state.followUpNotes=folEl?folEl.value.trim():(state.followUpNotes||'');
    if(!life(a).work_started_at){toast('Start work before completing this visit.',true);return}
    if(Number(a.proof_required||0)===1&&Number(a.proof_count||0)<1){toast('Please upload the required visit proof before completion.',true);return}
    if(!notes){toast('Add a work summary before completing the visit.',true);return}
    state.busy=true;
    var btn=shell.querySelector('[data-fo-self-finish]')||shell.querySelector('[data-fo-self-completion-form] button[type=submit]');if(btn)btn.disabled=true;
    try{
      // Save on HRMS before ending GPS. Failed validation must never stop tracking.
      await req(ep.endWork,{method:'POST',body:{assignment_id:assignmentId,day_action:'final_submit',stopped_at_device:mysqlNow(),work_date:localDateOnly(),completion_state:'completed',issue_reason:'none',manager_review_required:'auto',employee_notes:notes,site_observations:state.siteObservations,issue_notes:state.issueNotes,follow_up_notes:state.followUpNotes,delay_minutes:'0'}});
      state.showCompletion=false;
      var client=state.activeClient;
      var sessionId=Number((client&&client.state&&client.state.sessionId)||a.tracking_session_id||0);
      try{
        if(client&&client.state&&Number(client.state.sessionId)===sessionId){
          await client.stopSession({assignment_id:assignmentId,stopped_at_device:mysqlNow()});
          state.activeClient=null;
        }else if(sessionId&&ep.trackingStop){
          await req(ep.trackingStop,{method:'POST',body:{session_id:sessionId,assignment_id:assignmentId}});
          // Native app: tell the native collector this session is over (no-op outside the app).
          if(window.HRMSNativeFieldTracker&&typeof window.HRMSNativeFieldTracker.stop==='function')window.HRMSNativeFieldTracker.stop(sessionId);
        }
        toast('Visit completed and tracking stopped.');
      }catch(stopError){
        if(client&&typeof client.dispose==='function')client.dispose();else if(client&&typeof client.stopGps==='function')client.stopGps();state.activeClient=null;toast('Visit completed. Tracking stop on the server is unconfirmed — HRMS will reconcile on next open.',true)
      }
      if(window.HRMSWorkPresence&&window.HRMSWorkPresence.resumeAfterAssignment)window.HRMSWorkPresence.resumeAfterAssignment();
      state.view='list';await reload();
    }catch(e){toast(e.message||'Visit completion failed. Tracking remains active.',true)}
    finally{state.busy=false;if(btn&&btn.isConnected)btn.disabled=false}
  }
  function uploadProof(assignmentId){
    var notes=shell.querySelector('[data-fo-self-notes]')||shell.querySelector('[data-fo-self-completion-notes]');
    if(notes)state.completionNote=notes.value;
    var input=root.querySelector('[data-fo-self-proof-file]');
    if(!input)return;
    input.onchange=function(){
      var file=input.files&&input.files[0];input.value='';
      if(!file)return;
      if(!ep.proofUpload){toast('Proof uploader is not available.',true);return}
      var a=byId(assignmentId)||state.detail||{};
      if(!Number(a.tracking_session_id||0)){toast('Start the visit first. Proof is saved on the active tracking session.',true);return}
      var lastKey=String(file.name)+':'+String(file.size)+':'+String(file.lastModified||0);
      if(root.__foLastProofKey===lastKey&&(Date.now()-(root.__foLastProofAt||0))<8000){toast('That file was just uploaded. Wait a moment before uploading the same proof again.',true);return}
      var csrf=boot.csrf||{},hash=readCsrfCookie(csrf.cookieName)||csrf.hash||'',body=new FormData();
      body.append('proof',file);
      body.append('assignment_id',String(assignmentId));
      body.append('proof_type','site_photo');
      if(csrf.tokenName&&hash)body.append(csrf.tokenName,hash);
      var headers={Accept:'application/json','X-Requested-With':'XMLHttpRequest'};
      if(hash){headers[csrf.headerName||'X-CSRF-TOKEN']=hash;headers['X-CSRF-TOKEN']=hash}
      fetch(ep.proofUpload,{method:'POST',credentials:'same-origin',headers:headers,body:body}).then(function(r){
        return r.text().then(function(t){
          var j={};try{j=t?JSON.parse(t):{}}catch(err){throw new Error('The server did not return a valid response. HTTP '+r.status)}
          if(!r.ok||j.success===false)throw new Error(j.message||('Request failed ('+r.status+')'));
          return j.data!==undefined?j.data:j;
        });
      }).then(function(res){
        var proofId=Number((res&&res.data&&(res.data.proof_id||res.data.id))||(res&&res.proof_id)||0);
        if(!(proofId>0))throw new Error('Proof upload did not return a verified proof id.');
        root.__foLastProofKey=lastKey;root.__foLastProofAt=Date.now();
        return req(ep.proofUploaded,{method:'POST',body:{assignment_id:assignmentId,proof_id:proofId}})
      }).then(function(){
        toast('Proof uploaded.');
        var keepCompletion=state.showCompletion;
        state.visitRouteId=0;
        openDetail(assignmentId).then(function(){state.showCompletion=keepCompletion;loadEmployeeRoute(assignmentId,true);render()});
      }).catch(function(e){toast(e.message,true)});
    };
    input.click();
  }

  function openSelfCreate(){
    state.showCompletion=false;
    shell.innerHTML='<div class="fo-self-create-shell"><div class="fo-self-top"><div class="fo-self-heading"><button type="button" class="fo-self-back" data-fo-self-back-list>&larr; My Field Work</button><h1>New Field Visit</h1><p>Add the destination once, then use the same three-step visit workflow.</p></div></div>'+ 
      '<div class="fo-self-create-grid"><section class="fo-self-panel"><div class="fo-self-panel-head"><h2>Visit details</h2></div><div class="fo-self-panel-body"><form class="fo-self-form" data-fo-self-create-form>'+ 
      '<label class="fo-self-field"><span>Visit title *</span><input class="fo-self-input" name="title" maxlength="180" placeholder="e.g. Customer site inspection" required></label>'+ 
      '<label class="fo-self-field"><span>Client / site</span><input class="fo-self-input" name="client_name" maxlength="180" placeholder="Client or site name"></label>'+ 
      '<label class="fo-self-field"><span>Destination address *</span><input class="fo-self-input" name="destination_address" maxlength="500" placeholder="Address, building or nearby landmark" required></label>'+ 
      '<label class="fo-self-field"><span>Visit date</span><input class="fo-self-input" type="date" name="assignment_date" value="'+esc(state.date||today())+'" required></label>'+ 
      '<label class="fo-self-field"><span>Instructions</span><textarea class="fo-self-textarea" name="description" maxlength="2000" placeholder="Purpose of this field visit"></textarea></label>'+ 
      '<details class="fo-self-coordinate-fallback"><summary>Enter destination coordinates manually (optional)</summary><div class="fo-self-coordinate-row"><label class="fo-self-field"><span>Latitude</span><input class="fo-self-input" type="number" step="any" min="-90" max="90" name="destination_lat" data-fo-self-destination-lat></label><label class="fo-self-field"><span>Longitude</span><input class="fo-self-input" type="number" step="any" min="-180" max="180" name="destination_lng" data-fo-self-destination-lng></label></div></details>'+ 
      '<div class="fo-self-actions"><button type="button" class="fo-self-btn" data-fo-self-back-list>Cancel</button><button type="submit" class="fo-self-btn primary">Create Visit</button></div></form></div></section>'+ 
      '<section class="fo-self-panel fo-self-create-map-panel"><div class="fo-self-panel-head"><h2>Choose destination on map</h2><button type="button" class="fo-self-btn" data-fo-self-picker-refresh><i data-lucide="refresh-cw"></i> Refresh map</button></div><div class="fo-self-panel-body"><p class="fo-self-map-help">Tap the destination on the map, or use your current location if you are already there. GPS check-in may require a destination pin.</p>'+ 
      '<div class="fo-self-create-map" data-fo-self-create-map></div><div class="fo-self-create-location"><span data-fo-self-map-coordinates>No destination pin selected</span><button type="button" class="fo-self-btn" data-fo-self-use-current-location><i data-lucide="locate-fixed"></i> Use my location</button></div></div></section></div></div>';
    var map=null,marker=null;
    shell.querySelectorAll('[data-fo-self-back-list]').forEach(function(b){b.onclick=function(){if(map){map.remove();map=null}state.view='list';render()}});
    var mapEl=shell.querySelector('[data-fo-self-create-map]');
    function setPoint(lat,lng){
      if(!isFinite(lat)||!isFinite(lng)||Math.abs(lat)>90||Math.abs(lng)>180){toast('Invalid destination location.',true);return}
      shell.querySelector('[data-fo-self-destination-lat]').value=lat.toFixed(7);
      shell.querySelector('[data-fo-self-destination-lng]').value=lng.toFixed(7);
      shell.querySelector('[data-fo-self-map-coordinates]').textContent='Site pin: '+lat.toFixed(5)+', '+lng.toFixed(5);
      if(map){if(marker)marker.setLatLng([lat,lng]);else marker=L.marker([lat,lng]).addTo(map);map.setView([lat,lng],Math.max(14,map.getZoom()))}
    }
    if(window.L&&mapEl){
      map=L.map(mapEl).setView([17.3850,78.4867],11);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'&copy; OpenStreetMap'}).addTo(map);
      map.on('click',function(e){setPoint(e.latlng.lat,e.latlng.lng)});
      setTimeout(function(){if(map&&mapEl.isConnected)map.invalidateSize()},100);
    }else if(mapEl){mapEl.textContent='Map unavailable. Please reload when connected to choose a GPS destination.'}
    shell.querySelectorAll('[data-fo-self-destination-lat],[data-fo-self-destination-lng]').forEach(function(input){input.addEventListener('change',function(){var lat=parseFloat(shell.querySelector('[data-fo-self-destination-lat]').value),lng=parseFloat(shell.querySelector('[data-fo-self-destination-lng]').value);if(isFinite(lat)&&isFinite(lng))setPoint(lat,lng)});});
    var pickerRefresh=shell.querySelector('[data-fo-self-picker-refresh]');if(pickerRefresh)pickerRefresh.onclick=function(){if(!map){toast('Map unavailable.',true);return}map.invalidateSize();map.eachLayer(function(layer){if(layer instanceof L.TileLayer)layer.redraw()});};
    var locate=shell.querySelector('[data-fo-self-use-current-location]');
    if(locate)locate.onclick=function(){
      if(!navigator.geolocation){toast('Location is not available on this device.',true);return}
      locate.disabled=true;
      navigator.geolocation.getCurrentPosition(function(pos){locate.disabled=false;setPoint(pos.coords.latitude,pos.coords.longitude)},function(err){locate.disabled=false;toast((err&&err.message)||'Unable to acquire your location.',true)},{enableHighAccuracy:true,timeout:15000,maximumAge:0});
    };
    shell.querySelector('[data-fo-self-create-form]').onsubmit=async function(ev){
      ev.preventDefault();if(state.busy)return;
      var fd=new FormData(ev.target),lat=fd.get('destination_lat'),lng=fd.get('destination_lng');
      // Coordinates are optional only when site policy does not require geofencing.
      if((lat&&!lng)||(!lat&&lng)){toast('Select the destination pin on the map.',true);return}
      state.busy=true;var submit=ev.target.querySelector('[type=submit]');if(submit)submit.disabled=true;
      try{
        await req(ep.saveSelfAssignment,{method:'POST',body:{title:fd.get('title'),client_name:fd.get('client_name'),site_name:fd.get('client_name'),destination_address:fd.get('destination_address'),destination_lat:lat||null,destination_lng:lng||null,assignment_date:fd.get('assignment_date'),description:fd.get('description')}});
        toast('Field visit created. Choose Start Visit when ready.');if(map){map.remove();map=null}state.date=String(fd.get('assignment_date')||state.date);state.view='list';state.tab='today';await reload();
      }catch(e){toast(e.message||'Could not create the visit.',true)}finally{state.busy=false;if(submit&&submit.isConnected)submit.disabled=false}
    };
    icons();
  }

  async function reload(){try{var data=await req(ep.data);state.assignments=data.my_assignments||[];state.history=data.my_history_assignments||[];if(state.selectedId){state.detail=byId(state.selectedId)||state.detail}render()}catch(e){toast(e.message,true)}}
  function recoverActiveTracking(){
    if(!ep.activeWork)return;
    req(ep.activeWork).then(function(data){
      if(!(data&&data.has_active_session&&data.assignment))return null;
      // Regular browser resumes GPS; independent WebView reads server data.
      var startBrowser=!externalCollection();
      return recoverTracking(data.assignment,startBrowser).then(function(client){
        if(!client)return null;
        if(externalCollection()){
          return client;
        }
        return confirmBrowserGps(client,data.assignment,{userAction:false,refreshMap:false}).then(function(confirm){
          if(confirm&&confirm.success===false&&confirm.message)state.lastGpsError=confirm.message;
          return client;
        }).catch(function(err){
          state.lastGpsError=(err&&err.message)||'Automatic browser GPS recovery failed.';
          return client;
        });
      });
    }).catch(function(e){
      if(state.activeClient)stopPreviousClient();
      state.lastGpsError=(e&&e.message)||'Active session could not be verified.';
      console.warn('[HRMS Tracking] Active session could not be verified:',(e&&e.message)||'unknown');
    });
  }

  // Resume is read-only: never start/stop/recover a GPS session here.
  var resumeVisitPending=null;
  function resumeEmployeeFieldWork(){
    if(!root.isConnected||state.busy||resumeVisitPending||shell.querySelector('[data-fo-self-create-form]'))return;
    if(state.view==='detail'&&(state.showCompletion||state.detailTab==='proof'||state.detailTab==='review'))return;
    var view=state.view,id=Number(state.selectedId),tab=state.detailTab;
    resumeVisitPending=(async function(){
      var data=await req(ep.data);
      var detail=view==='detail'&&id&&ep.assignmentDetail?await req(ep.assignmentDetail+'?assignment_id='+encodeURIComponent(id)):null;
      if(!root.isConnected||state.busy||state.view!==view||Number(state.selectedId)!==id||state.detailTab!==tab||state.showCompletion||shell.querySelector('[data-fo-self-create-form]'))return;
      state.assignments=data.my_assignments||[];state.history=data.my_history_assignments||[];
      if(detail)state.detail=detail.assignment||detail;
      if(view==='detail'&&tab==='location'&&id)loadEmployeeRoute(id,true);
      render();
    })().catch(function(e){console.warn('[HRMS employee field resume]',e)}).finally(function(){resumeVisitPending=null});
    return resumeVisitPending;
  }
  var gpsReadTimer=window.setInterval(function(){
    if(!root.isConnected){window.clearInterval(gpsReadTimer);return;}
    if(state.busy||state.showCompletion||state.view!=='detail'||!state.detail||visitTrackingStatus(state.detail)!=='active'||!['overview','location'].includes(state.detailTab)||(window.EFactorWebViewLifecycle?window.EFactorWebViewLifecycle.isHidden():document.hidden))return;
    refreshGpsStatus(state.detail,true);
    if(state.detailTab==='location'){state.mapPreserveView=!!state.detailMap;loadEmployeeRoute(Number(state.detail.id),true);}
  },30000);
  if(window.EFactorWebViewLifecycle)window.EFactorWebViewLifecycle.register(root,{resume:resumeEmployeeFieldWork,dispose:function(){window.clearInterval(gpsReadTimer);stopPreviousClient();}});
  // Boot
  state.date=boot.today||today();
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&state.view==='detail')closeDrawer()});
  render();recoverActiveTracking();var params=new URLSearchParams(window.location.search);var aid=Number(params.get('assignment_id')||0);if(!aid){try{var hash=String(window.location.hash||'');var m=hash.match(/assignment_id=(\d+)/);if(m)aid=Number(m[1])}catch(e){}}if(aid)openDetail(aid)
})();
</script>
<link rel="stylesheet" href="<?= htmlspecialchars(base_url('HRMS_Assets/css/field-operations-v2.css?v=' . ((defined('FCPATH') ? (int) @filemtime(FCPATH . 'HRMS_Assets/css/field-operations-v2.css') : 0) ?: 20261214)), ENT_QUOTES, 'UTF-8'); ?>">
