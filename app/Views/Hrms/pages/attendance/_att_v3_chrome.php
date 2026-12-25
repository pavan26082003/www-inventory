<?php
/**
 * Shared Attendance module chrome — visual parity with Payroll V3 (pay-v3).
 * Include once per page after the root section opens.
 * Expects: $attActiveSlug (string), optional $attNavItems.
 * PHP 7.4 compatible.
 */
if (!isset($attActiveSlug)) {
    $attActiveSlug = '';
}

$attNavItems = isset($attNavItems) && is_array($attNavItems) ? $attNavItems : array(
    array('label' => 'Monthly', 'slug' => 'monthly-attendance', 'icon' => 'calendar-range'),
    array('label' => 'Manual', 'slug' => 'manual-attendance', 'icon' => 'clipboard-pen-line'),
    array('label' => 'Workbench', 'slug' => 'attendance-workbench', 'icon' => 'calendar-check-2'),
    array('label' => 'Settings', 'slug' => 'attendance-settings', 'icon' => 'sliders-horizontal'),
);

static $attV3ChromeStylesPrinted = false;
?>
<?php if (!$attV3ChromeStylesPrinted): $attV3ChromeStylesPrinted = true; ?>
<style>
/* Attendance V3 chrome — aligned to Payroll workspace (pay-v3) */
.att-v3{
    display:grid;
    gap:14px;
    width:100%;
    min-width:0;
    font-family:"Outfit",var(--ems-font,system-ui);
    color:var(--ems-text);
}
.att-v3 *,.att-v3 *::before,.att-v3 *::after{box-sizing:border-box}
.att-v3-nav{
    min-height:49px;
    padding:5px 7px;
    display:flex;
    align-items:center;
    gap:5px;
    background:var(--ems-surface);
    border:1px solid var(--ems-border);
    border-radius:8px;
    overflow-x:auto;
    scrollbar-width:none;
}
.att-v3-nav::-webkit-scrollbar{display:none}
.att-v3-nav a{
    height:38px;
    border:0;
    border-radius:7px;
    padding:0 15px;
    background:transparent;
    color:var(--ems-muted);
    font:inherit;
    font-size:12px;
    font-weight:650;
    display:inline-flex;
    align-items:center;
    gap:7px;
    text-decoration:none;
    white-space:nowrap;
    cursor:pointer;
    transition:background .14s ease,color .14s ease;
}
.att-v3-nav a svg{width:16px;height:16px}
.att-v3-nav a:hover{color:var(--ems-text-deep);background:var(--ems-surface-soft)}
.att-v3-nav a.is-active{background:#23276b;color:#fff}
.att-v3-hero{
    min-height:106px;
    padding:20px 22px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:18px;
    background:var(--ems-surface);
    border:1px solid var(--ems-border);
    border-radius:8px;
}
.att-v3-hero-copy{display:flex;align-items:center;gap:14px;min-width:0}
.att-v3-hero-icon{
    width:54px;height:54px;border-radius:10px;display:grid;place-items:center;
    background:var(--ems-primary-soft);color:var(--ems-primary);flex:none;
}
.att-v3-hero-icon svg{width:26px;height:26px}
.att-v3-kicker{
    display:block;margin-bottom:4px;font-size:10px;font-weight:700;
    letter-spacing:.08em;text-transform:uppercase;color:var(--ems-muted);
}
.att-v3-hero h1{margin:0;font-size:24px;line-height:1.1;color:var(--ems-text-deep);font-weight:650;letter-spacing:-.02em}
.att-v3-hero p{margin:6px 0 0;color:var(--ems-muted);font-size:12.5px;line-height:1.5;max-width:640px}
.att-v3-hero-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}
.att-v3-btn,.att-v3-month{
    min-height:39px;padding:0 13px;border:1px solid var(--ems-border);border-radius:8px;
    background:var(--ems-surface);color:var(--ems-text);font:inherit;font-size:12px;font-weight:650;
    display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;text-decoration:none;
}
.att-v3-btn:hover,.att-v3-month:hover{border-color:var(--ems-primary);color:var(--ems-primary)}
.att-v3-btn.primary{background:var(--ems-primary);border-color:var(--ems-primary);color:#fff}
.att-v3-btn.primary:hover{color:#fff;filter:brightness(1.05)}
.att-v3-btn:disabled{opacity:.55;cursor:not-allowed}
.att-v3-btn svg,.att-v3-month svg{width:15px;height:15px}
.att-v3-month input{border:0;background:transparent;color:inherit;font:inherit;font-size:12px;font-weight:650;outline:0;width:118px}
.att-v3-summary{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:12px;
}
.att-v3-summary.is-six{grid-template-columns:repeat(6,minmax(0,1fr))}
.att-v3-metric{
    height:83px;padding:14px 16px;display:grid;
    grid-template-columns:46px minmax(0,1fr) 34px;gap:12px;align-items:center;
    overflow:hidden;background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;
}
.att-v3-metric-icon{width:42px;height:42px;border-radius:10px;display:grid;place-items:center}
.att-v3-metric-icon svg{width:20px;height:20px}
.att-v3-metric-icon.purple{background:var(--ems-primary-soft);color:var(--ems-primary)}
.att-v3-metric-icon.green{background:var(--ems-green-soft);color:var(--ems-green)}
.att-v3-metric-icon.amber{background:var(--ems-orange-soft);color:var(--ems-orange)}
.att-v3-metric-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}
.att-v3-metric-icon.cyan{background:var(--ems-cyan-soft,var(--ems-blue-soft));color:var(--ems-cyan,var(--ems-blue))}
.att-v3-metric-copy{min-width:0}
.att-v3-metric-copy>span{display:block;color:var(--ems-muted);font-size:11px}
.att-v3-metric-copy strong{display:block;font-size:24px;line-height:1;margin-top:3px;color:var(--ems-text-deep);font-weight:650;letter-spacing:-.03em;font-variant-numeric:tabular-nums}
.att-v3-metric-copy small{display:block;color:var(--ems-muted);font-size:9.5px;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.att-v3-bars{height:38px;width:34px;display:flex;align-items:flex-end;justify-content:flex-end;gap:3px;overflow:hidden}
.att-v3-bars>span{display:block;width:5px;flex:0 0 5px;border-radius:4px;background:currentColor}
.att-v3-bars>span:nth-child(1){height:12px}
.att-v3-bars>span:nth-child(2){height:20px}
.att-v3-bars>span:nth-child(3){height:28px}
.att-v3-bars>span:nth-child(4){height:36px}
.att-v3-bars>span:nth-child(5){height:25px}
.att-v3-bars.purple{color:var(--ems-primary)}
.att-v3-bars.green{color:var(--ems-green)}
.att-v3-bars.amber{color:var(--ems-orange)}
.att-v3-bars.blue{color:var(--ems-blue)}
.att-v3-bars.cyan{color:var(--ems-cyan,var(--ems-blue))}
.att-v3-tabs{
    min-height:49px;padding:5px 7px;display:flex;align-items:center;gap:5px;
    background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;overflow-x:auto;
}
.att-v3-tabs button,.att-v3-tabs .att-v3-tab{
    height:38px;border:0;border-radius:7px;padding:0 15px;background:transparent;
    color:var(--ems-muted);font:inherit;font-size:12px;font-weight:650;
    display:inline-flex;align-items:center;gap:7px;cursor:pointer;white-space:nowrap;
}
.att-v3-tabs button svg,.att-v3-tabs .att-v3-tab svg{width:16px;height:16px}
.att-v3-tabs button.is-active,.att-v3-tabs .att-v3-tab.is-active{background:#23276b;color:#fff}
.att-v3-panel{
    background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;overflow:hidden;
}
.att-v3-panel-head{
    min-height:76px;padding:15px 18px;border-bottom:1px solid var(--ems-border);
    display:flex;align-items:center;justify-content:space-between;gap:15px;
}
.att-v3-panel-head h2,.att-v3-panel-head strong{margin:0;font-size:20px;color:var(--ems-text-deep);font-weight:650}
.att-v3-panel-head p,.att-v3-panel-head span{margin:5px 0 0;color:var(--ems-muted);font-size:11.5px;display:block}
.att-v3-pill{
    display:inline-flex;align-items:center;min-height:28px;padding:0 9px;border-radius:7px;
    font-size:10.5px;font-weight:700;background:var(--ems-surface-soft);color:var(--ems-muted);
}
.att-v3-pill.ok{background:var(--ems-green-soft);color:var(--ems-green)}
.att-v3-pill.warn{background:var(--ems-orange-soft);color:var(--ems-orange)}
.att-v3-table-wrap{overflow:auto}
.att-v3-table{width:100%;border-collapse:collapse;min-width:760px}
.att-v3-table th,.att-v3-table td{padding:11px 14px;border-bottom:1px solid var(--ems-border);text-align:left;vertical-align:middle;font-size:11.5px}
.att-v3-table th{background:var(--ems-surface-soft);color:var(--ems-muted);font-size:10px;text-transform:uppercase;letter-spacing:.03em}
.att-v3-table tbody tr:hover{background:var(--ems-primary-soft)}
@media (max-width:1100px){
    .att-v3-summary{grid-template-columns:repeat(2,minmax(0,1fr))}
    .att-v3-summary.is-six{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media (max-width:700px){
    .att-v3-hero{align-items:flex-start;flex-direction:column}
    .att-v3-hero-actions{width:100%}
    .att-v3-summary,.att-v3-summary.is-six{grid-template-columns:1fr}
    .att-v3-nav,.att-v3-tabs{overflow:auto}
}

/* Beat legacy page CSS so Payroll-aligned chrome wins */
.att-v3.hma-page,
.att-v3.ma-page,
.att-v3.awb2-page,
.att-v3.ats2-page{
    max-width:none!important;
    gap:14px;
    font-family:"Outfit",var(--ems-font,system-ui);
}
.att-v3 .att-v3-hero{
    min-height:106px!important;
    padding:20px 22px!important;
    display:flex!important;
    flex-direction:row!important;
    align-items:center!important;
    justify-content:space-between!important;
    gap:18px!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    background:var(--ems-surface)!important;
}
.att-v3 .att-v3-hero-icon{
    width:54px!important;height:54px!important;border-radius:10px!important;
    background:var(--ems-primary-soft)!important;color:var(--ems-primary)!important;
    border:0!important;
}
.att-v3 .att-v3-hero-icon svg{width:26px!important;height:26px!important}
.att-v3 .att-v3-summary{
    display:grid!important;
    grid-template-columns:repeat(4,minmax(0,1fr))!important;
    gap:12px!important;
    border:0!important;
    background:transparent!important;
    overflow:visible!important;
    padding:0!important;
}
.att-v3 .att-v3-summary.is-six{grid-template-columns:repeat(6,minmax(0,1fr))!important}
.att-v3 .att-v3-metric{
    height:83px!important;
    padding:14px 16px!important;
    display:grid!important;
    grid-template-columns:46px minmax(0,1fr) 34px!important;
    gap:12px!important;
    align-items:center!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    border-right:1px solid var(--ems-border)!important;
    background:var(--ems-surface)!important;
    box-shadow:none!important;
    min-height:0!important;
}
.att-v3 .att-v3-metric.is-primary,
.att-v3 .att-v3-metric.purple,
.att-v3 .att-v3-metric.green,
.att-v3 .att-v3-metric.orange,
.att-v3 .att-v3-metric.blue{background:var(--ems-surface)!important}
.att-v3 .att-v3-metric-copy>span,
.att-v3 .att-v3-metric-copy small{display:block!important}
.att-v3 .att-v3-metric-copy strong{display:block!important;font-size:24px!important;margin-top:3px!important;line-height:1!important}
.att-v3 .att-v3-tabs{
    min-height:49px!important;
    padding:5px 7px!important;
    display:flex!important;
    align-items:center!important;
    gap:5px!important;
    background:var(--ems-surface)!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    border-bottom:1px solid var(--ems-border)!important;
}
.att-v3 .att-v3-tabs button.is-active,
.att-v3 .att-v3-tabs .is-active,
.att-v3 .awb2-queue-tabs.att-v3-tabs button.is-active{
    background:#23276b!important;
    color:#fff!important;
    border-radius:7px!important;
}
.att-v3 .awb2-queue-tabs.att-v3-tabs button.is-active b{
    background:rgba(255,255,255,.18)!important;
    color:#fff!important;
}
.att-v3 > .awb2-queue-tabs.att-v3-tabs{
    min-height:49px!important;
    padding:5px 7px!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    background:var(--ems-surface)!important;
    gap:5px!important;
    flex-wrap:nowrap!important;
    overflow-x:auto!important;
}
.att-v3 > .awb2-queue-tabs.att-v3-tabs button{
    height:38px!important;
    min-height:38px!important;
    padding:0 15px!important;
    font-size:12px!important;
    font-weight:650!important;
    border-radius:7px!important;
    color:var(--ems-muted)!important;
    background:transparent!important;
}
.att-v3 > .awb2-queue-tabs.att-v3-tabs button svg{width:16px!important;height:16px!important}
.att-v3 > .awb2-queue-tabs.att-v3-tabs button b{
    min-width:1.2rem;
    padding:0 6px;
    border-radius:6px;
    background:var(--ems-surface-soft);
    color:var(--ems-text);
    font-size:10px;
}
.att-v3 .att-v3-btn.primary{background:var(--ems-primary)!important;border-color:var(--ems-primary)!important;color:#fff!important}
.att-v3 .ma-kpi-icon,
.att-v3 .hma-kpi-icon,
.att-v3 .ats2-design-icon,
.att-v3 .att-v3-metric-icon{
    position:static!important;
    inset:auto!important;
    width:42px!important;
    height:42px!important;
    margin:0!important;
}
.att-v3 .att-v3-bars{position:static!important;overflow:hidden!important;flex:none!important}
.att-v3 .att-v3-metric-copy,
.att-v3 .att-v3-metric-copy span,
.att-v3 .att-v3-metric-copy small,
.att-v3 .att-v3-metric-copy strong{display:block!important;position:static!important}
.att-v3 .ats2-workspace{border:0!important;background:transparent!important;overflow:visible!important}
.att-v3 .ats2-workspace > .att-v3-tabs{margin-bottom:0}
.att-v3 .hma-workspace > .att-v3-tabs{margin-bottom:0}
@media (max-width:1100px){
    .att-v3 .att-v3-summary{grid-template-columns:repeat(2,minmax(0,1fr))!important}
    .att-v3 .att-v3-summary.is-six{grid-template-columns:repeat(3,minmax(0,1fr))!important}
}
@media (max-width:700px){
    .att-v3 .att-v3-hero{flex-direction:column!important;align-items:flex-start!important}
    .att-v3 .att-v3-summary,
    .att-v3 .att-v3-summary.is-six{grid-template-columns:1fr!important}
}
</style>
<?php endif; ?>
