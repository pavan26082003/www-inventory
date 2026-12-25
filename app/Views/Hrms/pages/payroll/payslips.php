<?php
/**
 * Payslip Management. Uses the saved payroll run. PHP 7.4.
 */
$page = is_array($payslipPage ?? null) ? $payslipPage : array();
$run = is_array($page['run'] ?? null) ? $page['run'] : array();
$rows = is_array($page['rows'] ?? null) ? $page['rows'] : array();
$runs = is_array($page['runs'] ?? null) ? $page['runs'] : array();
$counts = is_array($page['counts'] ?? null) ? $page['counts'] : array();
$templates = is_array($page['templates'] ?? null) ? $page['templates'] : array();
$previews = is_array($page['previews'] ?? null) ? $page['previews'] : array();
$company = is_array($page['company'] ?? null) ? $page['company'] : array();
$selectedTemplate = (string) ($page['template'] ?? 'classic');
$runId = (int) ($run['id'] ?? 0);
$canGenerate = !empty($page['can_generate']) && !empty($canProcessPayroll);
$canRelease = !empty($page['can_release']) && !empty($canProcessPayroll);
$canProcess = !empty($canProcessPayroll);
$sample = !empty($page['preview_is_sample']);
$draftPreview = !empty($page['preview_is_draft']);
$monthLabel = (string) ($page['month_label'] ?? '');
$esc = isset($esc) && is_callable($esc) ? $esc : static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$money = static function ($amount) {
    return '₹' . number_format((float) $amount, 2);
};
$csrfName = function_exists('csrf_token') ? (string) csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$previewUrl = function_exists('site_url') ? site_url('hrms/admin/payroll/payslip-preview') : '';
$zipBase = function_exists('site_url') ? site_url('hrms/admin/payroll/payslip-zip/') : '';
$downloadBase = function_exists('site_url') ? site_url('hrms/admin/payroll/payslip-download/') : '';
$slipContext = (isset($hrms_context) && is_array($hrms_context)) ? $hrms_context : array();
$slipBrandName = trim((string) ($brand_name ?? ($slipContext['brand_name'] ?? ($slipContext['erp_brand_name'] ?? ''))));
if ($slipBrandName === '' || strcasecmp($slipBrandName, 'HRMS') === 0) {
    $slipBrandName = trim((string) ($slipContext['erp_brand_name'] ?? ''));
}
if ($slipBrandName === '') {
    $slipBrandName = 'Company';
}
$slipLogoPath = trim((string) ($slipContext['brand_logo_path'] ?? ''));
$slipLogoUrl = '';
if ($slipLogoPath !== '') {
    if (preg_match('/^(https?:)?\/\//i', $slipLogoPath) || strpos($slipLogoPath, 'data:') === 0) {
        $slipLogoUrl = $slipLogoPath;
    } elseif (function_exists('base_url')) {
        $slipLogoUrl = base_url(ltrim($slipLogoPath, '/'));
    }
}
$slipBrandInitial = strtoupper(substr($slipBrandName, 0, 1));
?>
<style>
    .pay-slip-panel{background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;overflow:hidden}
    .pay-slip-templates{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;padding:14px 16px 0}
    .pay-slip-template{min-height:68px;padding:12px 14px;display:grid;grid-template-columns:38px minmax(0,1fr);align-items:center;gap:10px;text-align:left;color:var(--ems-text);font:inherit;cursor:pointer;background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px}
    .pay-slip-template.is-selected{border-color:var(--ems-primary);box-shadow:inset 0 0 0 1px var(--ems-primary);background:var(--ems-primary-soft)}
    .pay-slip-template strong{display:block;font-size:12px;color:var(--ems-text-deep)}
    .pay-slip-template small{display:block;margin-top:3px;color:var(--ems-muted);font-size:11px;line-height:1.35}
    .pay-slip-template-icon{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:var(--ems-primary-soft);color:var(--ems-primary)}
    .pay-slip-template-icon svg{width:16px;height:16px}
    .pay-slip-stage{margin:14px 16px 16px;background:var(--ems-surface-soft);border:1px solid var(--ems-border);border-radius:8px;padding:22px;display:flex;justify-content:center}
    .pay-slip-panel .pay-v3-toolbar{grid-template-columns:minmax(220px,1fr) 180px auto}
    .pay-slip-paper{width:min(920px,100%);background:#fff;color:#111827;border-radius:8px;padding:18px 20px;box-shadow:0 10px 28px rgba(15,23,42,.08)}
    .pay-slip-paper table{width:100%;border-collapse:collapse;table-layout:fixed}
    .pay-slip-paper td{word-break:break-word}
    .pay-slip-fields{margin:14px 16px 0;padding:12px 14px;border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface)}
    .pay-slip-fields-head strong{display:block;font-size:13px;color:var(--ems-text-deep)}
    .pay-slip-fields-head p{margin:4px 0 0;color:var(--ems-muted);font-size:12px}
    .pay-slip-fields-add{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:12px}
    .pay-slip-fields-add select,.pay-slip-fields-add input{height:36px;min-width:180px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);padding:0 10px;font:inherit;font-size:12px}
    .pay-slip-fields-add input{flex:1}
    .pay-slip-field-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px 16px}
    .pay-slip-field-row{display:grid;grid-template-columns:minmax(120px,160px) minmax(0,1fr) auto;gap:8px;align-items:center;margin-top:8px}
    .pay-slip-field-grid .pay-slip-field-row{margin-top:0}
    .pay-slip-field-row span{font-size:12px;color:var(--ems-text)}
    .pay-slip-field-row input{height:36px;width:100%;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);padding:0 10px;font:inherit;font-size:12px}
    .pay-slip-field-group{margin:14px 0 2px;font-size:11px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:var(--ems-muted)}
    .pay-slip-note{margin:0 16px 16px;color:var(--ems-muted);font-size:11.5px}
    .pay-slip-actions,.pay-slip-head-actions{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;align-items:center}
    .pay-slip-menu{position:relative}
    .pay-slip-menu summary{cursor:pointer;list-style:none}
    .pay-slip-menu summary::-webkit-details-marker{display:none}
    .pay-slip-menu div{position:absolute;right:0;z-index:5;min-width:160px;background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;padding:4px;display:grid;box-shadow:0 8px 20px rgba(15,23,42,.08)}
    .pay-slip-menu button,.pay-slip-menu a{background:transparent;border:0;color:var(--ems-text);text-align:left;padding:8px 10px;border-radius:6px;font:inherit;font-size:12px;text-decoration:none;cursor:pointer}
    .pay-slip-menu button:hover,.pay-slip-menu a:hover{background:var(--ems-primary-soft)}
    .pay-slip-status{display:none;margin:0;padding:12px 14px;border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface);color:var(--ems-text);font-size:13px;line-height:1.45}
    .pay-slip-status.is-on{display:block}
    .pay-slip-status.is-ok{border-color:#86efac;background:#f0fdf4;color:#166534}
    .pay-slip-status.is-bad{border-color:#fca5a5;background:#fef2f2;color:#b91c1c}
    .pay-slip-preview{margin:0 16px 16px;border:1px solid var(--ems-border);border-radius:8px;overflow:hidden;background:var(--ems-surface)}
    .pay-slip-preview[hidden],.pay-slip-confirm[hidden]{display:none}
    .pay-slip-preview header{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 14px;border-bottom:1px solid var(--ems-border)}
    .pay-slip-preview iframe{display:block;width:100%;height:720px;border:0;background:#fff}
    .pay-slip-confirm{position:fixed;inset:0;z-index:90;display:flex;align-items:center;justify-content:center;margin:0;padding:24px;border:0;border-radius:0;background:rgba(15,23,42,.45)}
    .pay-slip-confirm-card{width:min(460px,100%);background:var(--ems-surface);color:var(--ems-text);border:1px solid var(--ems-border);border-radius:12px;padding:18px 18px 16px;box-shadow:0 16px 40px rgba(15,23,42,.25)}
    .pay-slip-confirm h3{margin:0 0 6px;font-size:16px;color:var(--ems-text-deep)}
    .pay-slip-confirm p{margin:0 0 14px;color:var(--ems-muted);font-size:13px}
    .pay-slip-paper .payslip-card{position:relative;background:#fff;border:1px solid #d5dde7;border-radius:8px;overflow:hidden;color:#1e293b}
    .pay-slip-paper .payslip-content{position:relative}
    .pay-slip-paper .brand-lockup{display:flex;align-items:center;gap:10px}
    .pay-slip-paper .brand-logo-img{width:46px;height:46px;border-radius:8px;object-fit:cover;background:#fff;flex:0 0 46px}
    .pay-slip-paper .brand-logo-fallback{width:46px;height:46px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#111827;color:#fff;font-size:16px;font-weight:800;flex:0 0 46px}
    .pay-slip-paper .payslip-watermark{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;opacity:.07;z-index:0}
    .pay-slip-paper .payslip-watermark img{width:220px;height:220px;object-fit:contain}
    .pay-slip-paper .payslip-watermark span{font-size:92px;font-weight:800;color:#142f59}
    .pay-slip-paper .brand-name{font-size:17px;font-weight:700;line-height:1.15;color:#102542}
    .pay-slip-paper .brand-tagline{font-size:11px;color:#475569;margin-top:2px}
    .pay-slip-paper .tpl1{padding:22px 24px 18px}
    .pay-slip-paper .tpl1-header,.pay-slip-paper .tpl4-header{display:flex;justify-content:space-between;align-items:center;gap:16px}
    .pay-slip-paper .tpl1-company-meta{text-align:right;font-size:11.5px;line-height:1.5;color:#334155}
    .pay-slip-paper .tpl1-banner{background:#16325c;color:#fff;text-align:center;font-size:16px;font-weight:700;letter-spacing:.4px;padding:9px 14px;margin:14px 0}
    .pay-slip-paper .tpl1-emp-grid,.pay-slip-paper .tpl3-emp-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px 24px;margin-bottom:16px}
    .pay-slip-paper .tpl1-emp-row{display:grid;grid-template-columns:128px 10px minmax(0,1fr);font-size:12.5px;line-height:1.45}
    .pay-slip-paper .tpl1-tables{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px}
    .pay-slip-paper .navy-table{width:100%;border-collapse:collapse;font-size:12.5px;table-layout:auto}
    .pay-slip-paper .navy-table th{background:#16325c;color:#fff;padding:8px 10px;text-align:left}
    .pay-slip-paper .navy-table td{padding:7px 10px;border:1px solid #cbd5e1}
    .pay-slip-paper .navy-table tfoot td{background:#dde7f3;font-weight:700}
    .pay-slip-paper .navy-table th:last-child,.pay-slip-paper .navy-table td:last-child{text-align:right}
    .pay-slip-paper .tpl1-net-box{display:grid;grid-template-columns:1fr 1.2fr;align-items:center;background:#e1f3e8;border-radius:8px;padding:12px 18px}
    .pay-slip-paper .tpl1-net-left{text-align:center;border-right:1px solid #9cc7ad;padding-right:14px}
    .pay-slip-paper .tpl1-net-label{font-size:11px;font-weight:700;color:#166534}
    .pay-slip-paper .tpl1-net-amount{font-size:24px;font-weight:700;color:#15803d}
    .pay-slip-paper .tpl1-net-words{padding-left:16px;font-size:13px;font-weight:600;text-align:center}
    .pay-slip-paper .tpl2-header{display:grid;grid-template-columns:1.15fr 1fr;align-items:center}
    .pay-slip-paper .tpl2-banner{background:#102a54;color:#fff;padding:18px 28px 22px 24px}
    .pay-slip-paper .tpl2-banner h2{margin:0;color:#fff;font-size:28px}
    .pay-slip-paper .tpl2-banner p{margin:3px 0 0;color:#dbeafe}
    .pay-slip-paper .tpl2-brand{padding:14px 20px;display:flex;justify-content:flex-end}
    .pay-slip-paper .tpl2-body{padding:14px 22px 18px}
    .pay-slip-paper .tpl2-info-card{background:#eef5fc;border-radius:8px;padding:14px 18px;margin-bottom:14px}
    .pay-slip-paper .tpl2-info-title{margin:0 0 10px;font-size:14px;color:#16325c}
    .pay-slip-paper .tpl2-info-grid,.pay-slip-paper .tpl2-kpi-grid,.pay-slip-paper .tpl2-mini-breakdown{display:grid;grid-template-columns:1fr 1fr;gap:8px 18px}
    .pay-slip-paper .tpl2-info-item{display:flex;gap:8px;align-items:center;font-size:12.5px}
    .pay-slip-paper .tpl2-info-label{min-width:110px;color:#475569;font-weight:600}
    .pay-slip-paper .tpl2-kpi{display:flex;gap:12px;align-items:center;padding:14px 16px;border-radius:8px;margin-top:14px}
    .pay-slip-paper .tpl2-kpi.earn{background:#e6f6ec;color:#166534}
    .pay-slip-paper .tpl2-kpi.deduct{background:#fce8eb;color:#b91c1c}
    .pay-slip-paper .tpl2-kpi-value{font-size:22px;font-weight:700}
    .pay-slip-paper .tpl2-mini-box{border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:12px}
    .pay-slip-paper .tpl2-mini-row{display:flex;justify-content:space-between;padding:3px 0}
    .pay-slip-paper .tpl2-takehome{display:grid;grid-template-columns:1.1fr 1fr;background:#16325c;color:#fff;border-radius:8px;padding:14px 20px;margin-top:14px}
    .pay-slip-paper .tpl2-takehome-amount{font-size:26px;font-weight:700}
    .pay-slip-paper .tpl2-takehome-right{padding-left:18px;font-size:12px;line-height:1.45}
    .pay-slip-paper .tpl3-header{display:grid;grid-template-columns:1fr 1.2fr;align-items:center;background:#132c54;color:#fff;padding:14px 20px}
    .pay-slip-paper .tpl3-header .brand-name,.pay-slip-paper .tpl3-title h2{color:#fff;margin:0}
    .pay-slip-paper .tpl3-header .brand-tagline,.pay-slip-paper .tpl3-title p{color:#dbeafe;margin:3px 0 0}
    .pay-slip-paper .tpl3-title{text-align:center}
    .pay-slip-paper .tpl3-body{padding:14px 20px 0}
    .pay-slip-paper .tpl3-section-bar{background:#d9e6f4;color:#102542;font-size:13px;font-weight:700;padding:6px 12px;margin-bottom:10px}
    .pay-slip-paper .tpl3-footer-bar{display:grid;grid-template-columns:repeat(3,1fr) 1.2fr;background:#132c54;color:#fff;padding:12px 16px;margin-top:14px}
    .pay-slip-paper .tpl3-foot-col{text-align:center;padding:0 8px}
    .pay-slip-paper .tpl3-foot-val{font-size:17px;font-weight:700}
    .pay-slip-paper .tpl3-foot-col.net{color:#facc15}
    .pay-slip-paper .tpl4-inner{padding:22px 26px 18px}
    .pay-slip-paper .tpl4-header{padding-bottom:14px;border-bottom:1px solid #cbd5e1}
    .pay-slip-paper .tpl4-pill{background:#dce9f9;color:#16325c;font-weight:700;font-size:13px;padding:7px 14px;border-radius:999px}
    .pay-slip-paper .tpl4-person{text-align:center;padding:16px 0}
    .pay-slip-paper .tpl4-person-name{font-size:20px;font-weight:700}
    .pay-slip-paper .tpl4-hero{background:#16325c;color:#fff;text-align:center;border-radius:8px;padding:20px 16px}
    .pay-slip-paper .tpl4-hero-amount{font-size:36px;font-weight:700}
    .pay-slip-paper .tpl4-summary{display:grid;grid-template-columns:repeat(3,1fr);text-align:center;padding:16px 0}
    .pay-slip-paper .tpl4-sum-val{font-size:18px;font-weight:700}
    .pay-slip-paper .tpl4-person-role{margin-top:4px;font-size:13px;color:#475569}
    .pay-slip-paper .tpl4-footer{text-align:center;font-size:12px;color:#475569}
    .pay-slip-paper .tpl4-wave{height:12px;background:linear-gradient(90deg,#1d4ed8,#16325c)}
    .pay-slip-paper .tpl4-extra{margin-top:8px;font-size:12px;color:#334155;line-height:1.5}
    .pay-slip-paper .tpl3-paid-badge{display:inline-block;background:#dcfce7;color:#166534;border-radius:999px;padding:1px 8px;font-weight:700}
    .pay-slip-paper .tpl2-bottom-bar{height:8px;background:#102a54}
    [data-payslip-templates] .pay-v3-btn:not(select){background:var(--ems-surface);color:var(--ems-text);border:1px solid var(--ems-primary)}
    [data-payslip-templates] .pay-v3-btn:not(select):hover{background:var(--ems-primary-soft);color:var(--ems-primary);border-color:var(--ems-primary)}
    [data-payslip-templates] .pay-v3-btn.primary{background:var(--ems-primary);color:#fff;border:1px solid var(--ems-primary-dark)}
    [data-payslip-templates] .pay-v3-btn.primary:hover{background:var(--ems-primary-dark);color:#fff;border-color:var(--ems-primary-dark)}
    [data-payslip-templates] .pay-slip-template.is-selected{background:var(--ems-surface);border-color:var(--ems-primary);color:var(--ems-text);box-shadow:inset 0 0 0 1px var(--ems-primary)}
    [data-payslip-templates] .pay-slip-template.is-selected strong{color:var(--ems-text-deep)}
    [data-payslip-templates] .pay-slip-template.is-selected small{color:var(--ems-muted)}
    [data-payslip-templates] .pay-slip-template.is-selected .pay-slip-template-icon{background:var(--ems-primary-soft);color:var(--ems-primary)}
    .pay-slip-busy{position:fixed;inset:0;z-index:80;display:flex;align-items:center;justify-content:center;background:rgba(15,23,42,.45);padding:24px}
    .pay-slip-busy[hidden]{display:none}
    .pay-slip-busy-card{width:min(420px,100%);background:var(--ems-surface);color:var(--ems-text);border:1px solid var(--ems-border);border-radius:12px;padding:22px 22px 18px;text-align:center;box-shadow:0 16px 40px rgba(15,23,42,.25)}
    .pay-slip-spinner{width:36px;height:36px;margin:0 auto 12px;border:3px solid var(--ems-border);border-top-color:var(--ems-primary);border-radius:50%;animation:pay-slip-spin .8s linear infinite}
    @keyframes pay-slip-spin{to{transform:rotate(360deg)}}
    .pay-slip-busy-card strong{display:block;font-size:16px;color:var(--ems-text-deep)}
    .pay-slip-busy-card p{margin:6px 0 14px;font-size:13px;color:var(--ems-muted)}
    .pay-slip-busy-track{height:8px;border-radius:99px;background:var(--ems-surface-soft);overflow:hidden}
    .pay-slip-busy-track span{display:block;height:100%;width:0;background:var(--ems-primary)}
    @media(max-width:1100px){.pay-slip-templates{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:900px){.pay-slip-templates,.pay-slip-field-grid,.pay-slip-paper .tpl1-emp-grid,.pay-slip-paper .tpl1-tables,.pay-slip-paper .tpl1-net-box,.pay-slip-paper .tpl2-header,.pay-slip-paper .tpl2-info-grid,.pay-slip-paper .tpl2-kpi-grid,.pay-slip-paper .tpl2-mini-breakdown,.pay-slip-paper .tpl2-takehome,.pay-slip-paper .tpl3-emp-grid,.pay-slip-paper .tpl3-footer-bar,.pay-slip-paper .tpl4-summary{grid-template-columns:1fr}.pay-slip-paper{padding:12px}.pay-slip-field-row{grid-template-columns:1fr}}
</style>
<section data-payslip-root
    data-run="<?= $runId; ?>"
    data-template="<?= $esc($selectedTemplate); ?>"
    data-csrf-name="<?= $esc($csrfName); ?>"
    data-csrf-hash="<?= $esc($csrfHash); ?>"
    data-generate-url="<?= $esc(function_exists('site_url') ? site_url('hrms/admin/payroll/generate-payslips') : ''); ?>"
    data-release-url="<?= $esc(function_exists('site_url') ? site_url('hrms/admin/payroll/release-payslips') : ''); ?>"
    data-template-url="<?= $esc(function_exists('site_url') ? site_url('hrms/admin/payroll/payslip-template') : ''); ?>"
    data-preview-url="<?= $esc($previewUrl); ?>"
    data-zip-url="<?= $esc($zipBase . $runId); ?>"
    data-can-generate="<?= $canGenerate ? '1' : '0'; ?>"
    data-can-release="<?= $canRelease ? '1' : '0'; ?>"
    data-company-name="<?= $esc($slipBrandName); ?>"
    data-company-logo="<?= $esc($slipLogoUrl); ?>"
    data-company-initial="<?= $esc($slipBrandInitial); ?>"
    data-payslip-view="register">
    <div class="pay-slip-busy" data-payslip-busy hidden>
        <div class="pay-slip-busy-card" role="status" aria-live="polite">
            <div class="pay-slip-spinner" aria-hidden="true"></div>
            <strong data-payslip-busy-title>Saving payslips</strong>
            <p data-payslip-busy-copy>Please keep this page open.</p>
            <div class="pay-slip-busy-track"><span data-payslip-busy-bar></span></div>
        </div>
    </div>
    <section class="pay-slip-panel" data-payslip-templates hidden>
        <div class="pay-v3-panel-head">
            <div>
                <h2>Templates</h2>
                <p data-payslip-template-copy>Standard Professional is selected. Each template keeps its own fields.</p>
            </div>
            <div class="pay-slip-head-actions">
                <button type="button" class="pay-v3-btn" data-payslip-show="register"><i data-lucide="arrow-left"></i> Register</button>
                <?php if (count($runs) > 1): ?>
                    <select class="pay-v3-btn" data-payslip-run aria-label="Payroll run" style="height:39px">
                        <?php foreach ($runs as $choice): ?>
                            <?php if (!is_array($choice)) { continue; } ?>
                            <option value="<?= (int) ($choice['id'] ?? 0); ?>" <?= (int) ($choice['id'] ?? 0) === $runId ? 'selected' : ''; ?>>
                                <?= $esc((string) ($choice['run_code'] ?? $choice['payroll_code'] ?? ('Run ' . (int) ($choice['id'] ?? 0)))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="button" class="pay-v3-btn primary" data-payslip-save-company>Save layout</button>
            </div>
        </div>
        <div class="pay-slip-templates">
            <button type="button" class="pay-slip-template is-selected" data-payslip-layout="template1">
                <span class="pay-slip-template-icon"><i data-lucide="table"></i></span>
                <span><strong>Standard Professional</strong><small>Formal payslip with employee rows and pay tables.</small></span>
            </button>
            <button type="button" class="pay-slip-template" data-payslip-layout="template2">
                <span class="pay-slip-template-icon"><i data-lucide="panels-top-left"></i></span>
                <span><strong>Modern Corporate</strong><small>Branded layout with take-home and payment details.</small></span>
            </button>
            <button type="button" class="pay-slip-template" data-payslip-layout="template3">
                <span class="pay-slip-template-icon"><i data-lucide="rows-3"></i></span>
                <span><strong>Detailed Breakdown</strong><small>Salary statement with a full employee block.</small></span>
            </button>
            <button type="button" class="pay-slip-template" data-payslip-layout="template4">
                <span class="pay-slip-template-icon"><i data-lucide="file-text"></i></span>
                <span><strong>Minimal Payslip</strong><small>Short slip with net pay and a small summary.</small></span>
            </button>
        </div>
        <div class="pay-slip-fields" data-payslip-fields>
            <div class="pay-slip-fields-head">
                <strong data-payslip-fields-title>Standard Professional fields</strong>
                <p>Only the fields on this payslip are listed. Rename one, change its value, or add and remove rows. The slip updates from this list.</p>
            </div>
            <div class="pay-slip-fields-add">
                <select data-payslip-field-pick aria-label="Add a predefined field"></select>
                <button type="button" class="pay-v3-btn" data-payslip-field-add>Add field</button>
                <input type="text" data-payslip-custom-name placeholder="New field name" aria-label="New field name">
                <button type="button" class="pay-v3-btn" data-payslip-custom-add>Add custom field</button>
                <button type="button" class="pay-v3-btn" data-payslip-logo-toggle aria-pressed="true">Remove logo</button>
            </div>
            <div data-payslip-field-list></div>
        </div>
        <div class="pay-slip-stage">
            <div class="pay-slip-paper" data-payslip-paper></div>
        </div>
        <p class="pay-slip-note">This preview uses the fields in the list. Save layout stores the selected layout for Generate. The downloaded payslip uses each employee’s payroll amounts. Released slips stay as they were.</p>
    </section>
    <section class="pay-slip-panel" data-payslip-register>
        <div class="pay-v3-panel-head">
            <div>
                <h2>Payslip Register</h2>
                <p>Generate new slips or replace generated ones. Released slips are kept.</p>
            </div>
            <div class="pay-slip-head-actions">
                <button type="button" class="pay-v3-btn" data-payslip-show="templates"><i data-lucide="layout-template"></i> Templates</button>
                <span class="pay-v3-count"><?= number_format((int) ($counts['employees'] ?? 0)); ?> employees</span>
            </div>
        </div>
        <?php if ($runId <= 0): ?>
            <div class="pay-v3-empty"><strong>No payroll run for this period.</strong><div>Calculate payroll in This Month, then return here.</div></div>
        <?php elseif (empty($rows)): ?>
            <div class="pay-v3-empty"><strong>This run has no employee snapshots.</strong><div>Official payslips need a calculated payroll run.</div></div>
        <?php else: ?>
            <div class="pay-v3-toolbar">
                <label class="pay-v3-search"><i data-lucide="search"></i><input type="search" data-payslip-search placeholder="Search employee or code" aria-label="Search payslips"></label>
                <select data-payslip-filter aria-label="Payslip status">
                    <option value="">All statuses</option>
                    <option value="not generated">Not generated</option>
                    <option value="generated">Generated</option>
                    <option value="released">Released</option>
                    <option value="failed">Failed</option>
                </select>
                <div class="pay-slip-actions">
                    <button type="button" class="pay-v3-btn" data-payslip-generate-selected <?= $canGenerate ? '' : 'disabled'; ?>>Generate selected</button>
                    <button type="button" class="pay-v3-btn" data-payslip-replace-selected <?= $canGenerate ? '' : 'disabled'; ?>>Replace selected</button>
                    <button type="button" class="pay-v3-btn" data-payslip-release-selected <?= $canRelease ? '' : 'disabled'; ?>>Release selected</button>
                    <button type="button" class="pay-v3-btn" data-payslip-release-all <?= $canRelease ? '' : 'disabled'; ?>>Release all</button>
                    <a class="pay-v3-btn" data-payslip-zip-selected href="<?= $esc($zipBase . $runId); ?>">Download ZIP</a>
                </div>
            </div>
            <div class="pay-slip-preview" data-payslip-preview-panel hidden>
                <header><strong data-payslip-modal-title>Employee payslip</strong><button type="button" class="pay-v3-btn" data-payslip-close>Close</button></header>
                <iframe title="Payslip preview" data-payslip-frame src="about:blank"></iframe>
            </div>
            <div class="pay-slip-confirm" data-payslip-confirm hidden>
                <div class="pay-slip-confirm-card" role="dialog" aria-modal="true" aria-labelledby="pay-slip-confirm-title">
                    <h3 id="pay-slip-confirm-title">Release payslips</h3>
                    <p data-payslip-confirm-copy>Released payslips become available to the matching employee.</p>
                    <div style="display:flex;gap:8px;justify-content:flex-end">
                        <button type="button" class="pay-v3-btn" data-payslip-confirm-cancel>Cancel</button>
                        <button type="button" class="pay-v3-btn primary" data-payslip-confirm-ok>Release</button>
                    </div>
                </div>
            </div>
            <div class="pay-v3-table-wrap">
                <table class="pay-v3-table">
                    <thead>
                        <tr>
                            <th><input type="checkbox" data-payslip-all aria-label="Select employees"></th>
                            <th>Employee</th><th>Department</th><th>Period</th><th>Net payable</th><th>Payment</th><th>Payslip</th><th>Release</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $search = strtolower((string) ($row['employee_name'] ?? '') . ' ' . (string) ($row['employee_code'] ?? '') . ' ' . (string) ($row['generation_status'] ?? '') . ' ' . (string) ($row['release_status'] ?? ''));
                        ?>
                        <tr data-payslip-row data-search="<?= $esc($search); ?>" data-user="<?= (int) ($row['user_id'] ?? 0); ?>">
                            <td><input type="checkbox" data-payslip-check value="<?= (int) ($row['user_id'] ?? 0); ?>" aria-label="Select <?= $esc((string) ($row['employee_name'] ?? 'employee')); ?>"></td>
                            <td><strong><?= $esc((string) ($row['employee_name'] ?? '')); ?></strong><div><?= $esc((string) ($row['employee_code'] ?? '')); ?></div></td>
                            <td><?= $esc((string) (($row['department'] ?? '') !== '' ? $row['department'] : ($row['designation'] ?? ''))); ?></td>
                            <td><?= $esc($monthLabel); ?></td>
                            <td><?= $esc($money($row['net_payable'] ?? 0)); ?></td>
                            <td><?= $esc(ucwords(str_replace('_', ' ', (string) ($row['payment_status'] ?? '')))); ?></td>
                            <td data-payslip-gen><?= $esc((string) ($row['generation_status'] ?? '')); ?></td>
                            <td><?= $esc((string) ($row['release_status'] ?? '')); ?></td>
                            <td>
                                <details class="pay-slip-menu">
                                    <summary class="pay-v3-btn">Actions</summary>
                                    <div>
                                        <button type="button" data-payslip-preview data-item="<?= (int) ($row['item_id'] ?? 0); ?>">Preview</button>
                                        <?php if ($canGenerate): ?><button type="button" data-payslip-one-generate data-user="<?= (int) ($row['user_id'] ?? 0); ?>">Generate</button><button type="button" data-payslip-one-replace data-user="<?= (int) ($row['user_id'] ?? 0); ?>">Replace</button><?php endif; ?>
                                        <?php if (!empty($row['can_download'])): ?><a href="<?= $esc($downloadBase . (int) $row['payslip_id']); ?>" target="_blank" rel="noopener">Download</a><?php endif; ?>
                                        <?php if ($canRelease && (string) ($row['release_status'] ?? '') !== 'Released' && (string) ($row['generation_status'] ?? '') === 'Generated'): ?>
                                            <button type="button" data-payslip-one-release data-user="<?= (int) ($row['user_id'] ?? 0); ?>">Release</button>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="pay-v3-empty" data-payslip-none hidden>No employees match this search.</div>
        <?php endif; ?>
    </section>
    <div class="pay-slip-status" data-payslip-status role="status"></div>
</section>
<script>
(function () {
    var root = document.querySelector('[data-payslip-root]');
    if (!root || root.getAttribute('data-bound') === '1') return;
    root.setAttribute('data-bound', '1');
    var scope = root.closest('[data-payroll-workspace]') || root;
    var status = root.querySelector('[data-payslip-status]');
    var saveLabelTimer = 0;
    var activeLayout = 'template1';
    var layoutNames = {
        template1: 'Standard Professional',
        template2: 'Modern Corporate',
        template3: 'Detailed Breakdown',
        template4: 'Minimal Payslip'
    };
    if (layoutNames[root.getAttribute('data-template') || '']) {
        activeLayout = root.getAttribute('data-template');
    }
    var companyName = root.getAttribute('data-company-name') || 'Company';
    var companyLogo = root.getAttribute('data-company-logo') || '';
    var companyInitial = root.getAttribute('data-company-initial') || 'C';
    var layoutState = {};
    function seedFields(prefix) {
        var now = new Date();
        var month = now.toLocaleString('en-IN', { month: 'long' });
        var year = String(now.getFullYear());
        var pay = [
            ['basic', 'Basic Salary', '0', 'earning'],
            ['hra', 'House Rent Allowance', '0', 'earning'],
            ['conveyance', 'Conveyance Allowance', '0', 'earning'],
            ['pf', 'Provident Fund', '0', 'deduction'],
            ['pt', 'Professional Tax', '0', 'deduction']
        ];
        var company = [
            ['companyName', 'Company Name', companyName, 'detail'],
            ['tagline', 'Tagline', '', 'detail']
        ];
        var period = [
            ['month', 'Payslip Month', month, 'detail'],
            ['year', 'Payslip Year', year, 'detail']
        ];
        var packs = {
            template1: company.concat([
                ['companyAddress', 'Company Address', '', 'detail'],
                ['companyEmail', 'Company Email', '', 'detail'],
                ['companyPhone', 'Company Phone', '', 'detail']
            ], period, [
                ['employeeName', 'Employee Name', '', 'detail'],
                ['employeeId', 'Employee ID', '', 'detail'],
                ['department', 'Department', '', 'detail'],
                ['designation', 'Designation', '', 'detail'],
                ['employmentType', 'Employment Type', '', 'detail'],
                ['joiningDate', 'Joining Date', '', 'detail'],
                ['workingDays', 'Working Days', '', 'detail'],
                ['paidDays', 'Paid Days', '', 'detail'],
                ['lop', 'Leave Without Pay', '', 'detail'],
                ['paymentMode', 'Payment Mode', '', 'detail']
            ], pay),
            template2: company.concat(period, [
                ['employeeName', 'Employee Name', '', 'detail'],
                ['employeeId', 'Employee ID', '', 'detail'],
                ['department', 'Department', '', 'detail'],
                ['designation', 'Designation', '', 'detail'],
                ['employmentType', 'Employment Type', '', 'detail'],
                ['joiningDate', 'Joining Date', '', 'detail'],
                ['workingDays', 'Working Days', '', 'detail'],
                ['paidDays', 'Paid Days', '', 'detail'],
                ['lop', 'Leave Without Pay', '', 'detail'],
                ['paymentMode', 'Payment Mode', '', 'detail'],
                ['bankName', 'Bank Name', '', 'detail'],
                ['accountNumber', 'Bank Account Number', '', 'detail'],
                ['paymentStatus', 'Payment Status', 'Paid', 'detail']
            ], pay),
            template3: company.concat(period, [
                ['employeeId', 'Employee ID', '', 'detail'],
                ['employeeName', 'Employee Name', '', 'detail'],
                ['department', 'Department', '', 'detail'],
                ['designation', 'Designation', '', 'detail'],
                ['employmentType', 'Employment Type', '', 'detail'],
                ['workingDays', 'Working Days', '', 'detail'],
                ['paidDays', 'Paid Days', '', 'detail'],
                ['lop', 'Leave Without Pay', '', 'detail'],
                ['joiningDate', 'Joining Date', '', 'detail'],
                ['paymentMode', 'Payment Mode', '', 'detail'],
                ['paymentStatus', 'Payment Status', 'Paid', 'detail']
            ], pay),
            template4: company.concat(period, [
                ['employeeName', 'Employee Name', '', 'detail'],
                ['employeeId', 'Employee ID', '', 'detail'],
                ['designation', 'Designation', '', 'detail'],
                ['paidDays', 'Paid Days', '', 'detail']
            ], pay)
        };
        return (packs[prefix] || []).map(function (row) {
            return { id: prefix + '-' + row[0], key: row[0], label: row[1], value: row[2], group: row[3], onSlip: true };
        });
    }
    var templatesReady = false;
    function ensureTemplates() {
        if (templatesReady) return;
        Object.keys(layoutNames).forEach(function (key) {
            layoutState[key] = { fields: seedFields(key), showLogo: true };
        });
        templatesReady = true;
        paintLayouts();
    }
    function say(text, tone) {
        if (!status) return;
        status.textContent = text || '';
        status.classList.toggle('is-on', !!text);
        status.classList.toggle('is-ok', tone === 'ok');
        status.classList.toggle('is-bad', tone === 'bad');
        if (text && tone && status.scrollIntoView) status.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }
    function money(amount) {
        var value = Number(amount) || 0;
        return '₹' + value.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function sumRows(rows) {
        return rows.reduce(function (total, row) { return total + (Number(row.amount) || 0); }, 0);
    }
    function wordsUnderThousand(num) {
        var ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        var tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        var result = '';
        if (num >= 100) { result += ones[Math.floor(num / 100)] + ' Hundred '; num %= 100; }
        if (num >= 20) { result += tens[Math.floor(num / 10)] + ' '; num %= 10; }
        if (num > 0) result += ones[num] + ' ';
        return result.trim();
    }
    function rupeesInWords(amount) {
        var n = Math.floor(Math.abs(Number(amount) || 0));
        if (!n) return 'Zero Rupees Only';
        var crore = Math.floor(n / 10000000); n %= 10000000;
        var lakh = Math.floor(n / 100000); n %= 100000;
        var thousand = Math.floor(n / 1000); n %= 1000;
        var parts = [];
        if (crore) parts.push(wordsUnderThousand(crore) + ' Crore');
        if (lakh) parts.push(wordsUnderThousand(lakh) + ' Lakh');
        if (thousand) parts.push(wordsUnderThousand(thousand) + ' Thousand');
        if (n) parts.push(wordsUnderThousand(n));
        return parts.join(' ') + ' Rupees Only';
    }
    function layoutNow() { return layoutState[activeLayout]; }
    function findField(state, id) {
        for (var i = 0; i < state.fields.length; i++) {
            if (state.fields[i].id === id) return state.fields[i];
        }
        return null;
    }
    function slipFields(state, group) {
        return state.fields.filter(function (item) { return item.onSlip && item.group === group; });
    }
    function amountOf(item) {
        var raw = String(item.value == null ? '' : item.value).replace(/,/g, '');
        var value = Number(raw);
        return isNaN(value) ? 0 : value;
    }
    function totals(state) {
        var earned = slipFields(state, 'earning').reduce(function (sum, item) { return sum + amountOf(item); }, 0);
        var deducted = slipFields(state, 'deduction').reduce(function (sum, item) { return sum + amountOf(item); }, 0);
        return { earned: earned, deducted: deducted, net: earned - deducted };
    }
    function employeeRow(label, value) {
        return '<div class="tpl1-emp-row"><strong>' + esc(label || 'Field') + '</strong><span>:</span><span>' + esc(value || '-') + '</span></div>';
    }
    function slot(state, key) {
        for (var i = 0; i < state.fields.length; i++) {
            if (state.fields[i].onSlip && state.fields[i].key === key) return state.fields[i];
        }
        return null;
    }
    function slotText(state, key) {
        var item = slot(state, key);
        return item ? String(item.value || '').trim() : '';
    }
    function rowsFor(state, keys) {
        return keys.map(function (key) {
            var item = slot(state, key);
            return item ? employeeRow(item.label, item.value) : '';
        }).join('');
    }
    function extraDetails(state, usedKeys) {
        return slipFields(state, 'detail').filter(function (item) {
            return !item.key || usedKeys.indexOf(item.key) === -1;
        });
    }
    function monthYear(state) {
        return [slotText(state, 'month'), slotText(state, 'year')].filter(Boolean).join(' ');
    }
    function shortMonthYear(state) {
        var month = slotText(state, 'month');
        var year = slotText(state, 'year');
        return [month ? month.substring(0, 3).toUpperCase() : '', year].filter(Boolean).join(' ');
    }
    function moneyRows(items) {
        return items.map(function (item) {
            return { name: item.label || 'Amount', amount: amountOf(item) };
        });
    }
    function salaryTable(title, rows, total) {
        if (!rows.length) return '';
        var body = rows.map(function (row) {
            return '<tr><td>' + esc(row.name) + '</td><td>' + money(row.amount) + '</td></tr>';
        }).join('');
        return '<table class="navy-table"><thead><tr><th colspan="2">' + esc(title) + '</th></tr></thead><tbody>' + body + '</tbody><tfoot><tr><td>Total ' + esc(title) + '</td><td>' + money(total) + '</td></tr></tfoot></table>';
    }
    function logoMark(state) {
        if (!state.showLogo) return '';
        if (companyLogo) return '<img class="brand-logo-img" src="' + esc(companyLogo) + '" alt="' + esc(companyName) + ' logo">';
        return '<div class="brand-logo-fallback" aria-hidden="true">' + esc(companyInitial) + '</div>';
    }
    function watermarkMarkup(state) {
        if (!state.showLogo) return '';
        if (companyLogo) return '<div class="payslip-watermark" aria-hidden="true"><img src="' + esc(companyLogo) + '" alt=""></div>';
        return '<div class="payslip-watermark" aria-hidden="true"><span>' + esc(companyInitial) + '</span></div>';
    }
    function wrapSlip(className, state, inner) {
        return '<article class="payslip-card ' + className + '">' + watermarkMarkup(state) + '<div class="payslip-content">' + inner + '</div></article>';
    }
    function brandMarkup(state) {
        var name = slot(state, 'companyName');
        var tag = slot(state, 'tagline');
        var typed = name ? String(name.value || '').trim() : '';
        var nameText = typed || companyName;
        var tagHtml = tag ? '<div class="brand-tagline">' + esc(tag.value || '') + '</div>' : '';
        return '<div class="brand-lockup">' + logoMark(state) + '<div><div class="brand-name">' + esc(nameText) + '</div>' + tagHtml + '</div></div>';
    }
    function renderTemplate1(state) {
        var figures = totals(state);
        var used = ['companyName', 'tagline', 'companyAddress', 'companyEmail', 'companyPhone', 'month', 'year', 'employeeName', 'employeeId', 'department', 'designation', 'employmentType', 'joiningDate', 'workingDays', 'paidDays', 'lop', 'paymentMode'];
        var meta = ['companyAddress', 'companyEmail', 'companyPhone'].map(function (key) {
            var item = slot(state, key);
            return item && String(item.value || '').trim() ? esc(item.value) : '';
        }).filter(Boolean).join('<br>');
        var period = monthYear(state);
        var people = rowsFor(state, ['employeeName', 'employeeId', 'department', 'designation', 'employmentType', 'joiningDate', 'workingDays', 'paidDays', 'lop', 'paymentMode'])
            + extraDetails(state, used).map(function (item) { return employeeRow(item.label, item.value); }).join('');
        var earnedRows = moneyRows(slipFields(state, 'earning'));
        var deductedRows = moneyRows(slipFields(state, 'deduction'));
        return wrapSlip('tpl1', state, '<div class="tpl1-header"><div>' + brandMarkup(state) + '</div><div class="tpl1-company-meta">' + meta + '</div></div><div class="tpl1-banner">PAYSLIP' + (period ? ' – ' + esc(period) : '') + '</div><div class="tpl1-emp-grid">' + people + '</div><div class="tpl1-tables">' + salaryTable('Earnings', earnedRows, figures.earned) + salaryTable('Deductions', deductedRows, figures.deducted) + '</div><div class="tpl1-net-box"><div class="tpl1-net-left"><div class="tpl1-net-label">NET SALARY PAYABLE</div><div class="tpl1-net-amount">' + money(figures.net) + '</div></div><div class="tpl1-net-words">' + esc(rupeesInWords(figures.net)) + '</div></div>');
    }
    function renderTemplate2(state) {
        var figures = totals(state);
        var infoKeys = ['employeeName', 'employeeId', 'department', 'designation', 'employmentType', 'joiningDate', 'workingDays', 'paidDays', 'lop'];
        var used = ['companyName', 'tagline', 'month', 'year'].concat(infoKeys, ['paymentMode', 'bankName', 'accountNumber', 'paymentStatus']);
        var info = infoKeys.map(function (key) {
            var item = slot(state, key);
            return item ? '<div class="tpl2-info-item"><span class="tpl2-info-label">' + esc(item.label || 'Field') + '</span><span>' + esc(item.value || '-') + '</span></div>' : '';
        }).join('') + extraDetails(state, used).map(function (item) {
            return '<div class="tpl2-info-item"><span class="tpl2-info-label">' + esc(item.label || 'Field') + '</span><span>' + esc(item.value || '-') + '</span></div>';
        }).join('');
        var mini = function (items) {
            return items.map(function (item) {
                return '<div class="tpl2-mini-row"><span>' + esc(item.label || 'Amount') + '</span><strong>' + money(amountOf(item)) + '</strong></div>';
            }).join('');
        };
        var earned = slipFields(state, 'earning');
        var deducted = slipFields(state, 'deduction');
        var payBits = [
            slot(state, 'paymentMode') ? 'Mode: ' + esc(slotText(state, 'paymentMode') || '-') : '',
            slot(state, 'bankName') ? 'Bank: ' + esc(slotText(state, 'bankName') || '-') : '',
            slot(state, 'accountNumber') ? 'Account: ' + esc(slotText(state, 'accountNumber') || '-') : '',
            slot(state, 'paymentStatus') ? 'Status: ' + esc(slotText(state, 'paymentStatus') || '-') : ''
        ].filter(Boolean).join('<br>');
        var period = monthYear(state);
        var breakdown = (earned.length || deducted.length) ? '<div class="tpl2-mini-breakdown"><div class="tpl2-mini-box"><strong>Earnings Breakdown</strong>' + (mini(earned) || '<div class="tpl2-mini-row"><span>-</span></div>') + '</div><div class="tpl2-mini-box"><strong>Deductions Breakdown</strong>' + (mini(deducted) || '<div class="tpl2-mini-row"><span>-</span></div>') + '</div></div>' : '';
        return wrapSlip('tpl2', state, '<div class="tpl2-header"><div class="tpl2-banner"><h2>PAYSLIP</h2><p>' + esc(period || 'MONTH YEAR') + '</p></div><div class="tpl2-brand">' + brandMarkup(state) + '</div></div><div class="tpl2-body"><div class="tpl2-info-card"><h3 class="tpl2-info-title">Employee Information</h3><div class="tpl2-info-grid">' + info + '</div></div><div class="tpl2-kpi-grid"><div class="tpl2-kpi earn"><div><div>Total Earnings</div><div class="tpl2-kpi-value">' + money(figures.earned) + '</div></div></div><div class="tpl2-kpi deduct"><div><div>Deductions</div><div class="tpl2-kpi-value">' + money(figures.deducted) + '</div></div></div></div>' + breakdown + '<div class="tpl2-takehome"><div><div>TAKE HOME SALARY</div><div class="tpl2-takehome-amount">' + money(figures.net) + '</div></div><div class="tpl2-takehome-right">' + (payBits ? '<strong>Payment Details</strong><br>' + payBits : esc(rupeesInWords(figures.net))) + '</div></div></div><div class="tpl2-bottom-bar"></div>');
    }
    function renderTemplate3(state) {
        var figures = totals(state);
        var leftKeys = ['employeeName', 'department', 'designation'];
        var rightKeys = ['employmentType', 'workingDays', 'paidDays', 'lop', 'joiningDate'];
        var used = ['companyName', 'tagline', 'month', 'year', 'employeeId', 'paymentMode', 'paymentStatus'].concat(leftKeys, rightKeys);
        var extras = extraDetails(state, used).map(function (item) { return employeeRow(item.label, item.value); }).join('');
        var period = monthYear(state);
        var idItem = slot(state, 'employeeId');
        var subtitle = [period, idItem ? (idItem.label || 'Employee ID') + ': ' + (idItem.value || '-') : ''].filter(Boolean).join(' | ');
        var mode = slot(state, 'paymentMode');
        var status = slot(state, 'paymentStatus');
        var payMeta = (mode ? '<div>Payment Mode: ' + esc(slotText(state, 'paymentMode') || '-') + '</div>' : '')
            + (status ? '<div>Payment Status: <span class="tpl3-paid-badge">' + esc(slotText(state, 'paymentStatus') || '-') + '</span></div>' : '');
        var earnedRows = moneyRows(slipFields(state, 'earning'));
        var deductedRows = moneyRows(slipFields(state, 'deduction'));
        return wrapSlip('tpl3', state, '<div class="tpl3-header"><div>' + brandMarkup(state) + '</div><div class="tpl3-title"><h2>Salary Statement</h2>' + (subtitle ? '<p>' + esc(subtitle) + '</p>' : '') + '</div></div><div class="tpl3-body"><div class="tpl3-section-bar">EMPLOYEE DETAILS</div><div class="tpl3-emp-grid"><div>' + rowsFor(state, leftKeys) + '</div><div>' + rowsFor(state, rightKeys) + '</div>' + extras + '</div><div class="tpl1-tables">' + salaryTable('Earnings', earnedRows, figures.earned) + salaryTable('Deductions', deductedRows, figures.deducted) + '</div></div><div class="tpl3-footer-bar"><div class="tpl3-foot-col"><div>Gross Earnings</div><div class="tpl3-foot-val">' + money(figures.earned) + '</div></div><div class="tpl3-foot-col"><div>Total Deductions</div><div class="tpl3-foot-val">' + money(figures.deducted) + '</div></div><div class="tpl3-foot-col net"><div>Net Pay</div><div class="tpl3-foot-val">' + money(figures.net) + '</div></div><div class="tpl3-foot-col">' + payMeta + '</div></div>');
    }
    function renderTemplate4(state) {
        var figures = totals(state);
        var used = ['companyName', 'tagline', 'month', 'year', 'employeeName', 'employeeId', 'designation', 'paidDays'];
        var name = slot(state, 'employeeName');
        var id = slot(state, 'employeeId');
        var role = slot(state, 'designation');
        var days = slot(state, 'paidDays');
        var person = [name ? (name.value || 'Employee Name') : '', id ? (id.value || 'Employee ID') : ''].filter(Boolean).join(' | ');
        var extras = extraDetails(state, used).map(function (item) {
            return esc(item.label || 'Field') + ': ' + esc(item.value || '-');
        }).join('<br>');
        var pill = shortMonthYear(state);
        return wrapSlip('tpl4', state, '<div class="tpl4-inner"><div class="tpl4-header">' + brandMarkup(state) + (pill ? '<div class="tpl4-pill">' + esc(pill) + '</div>' : '') + '</div><div class="tpl4-person">' + (person ? '<div class="tpl4-person-name">' + esc(person) + '</div>' : '') + (role ? '<div class="tpl4-person-role">' + esc(role.value || 'Designation') + '</div>' : '') + (extras ? '<div class="tpl4-extra">' + extras + '</div>' : '') + '</div><div class="tpl4-hero"><div class="tpl4-hero-amount">' + money(figures.net) + '</div><div>Net salary credited</div></div><div class="tpl4-summary"><div><div>Gross Salary</div><div class="tpl4-sum-val">' + money(figures.earned) + '</div></div><div><div>Deductions</div><div class="tpl4-sum-val">' + money(figures.deducted) + '</div></div>' + (days ? '<div><div>Paid Days</div><div class="tpl4-sum-val">' + esc(days.value || '-') + '</div></div>' : '') + '</div><div class="tpl4-footer">This is a computer-generated salary slip.</div></div><div class="tpl4-wave"></div>');
    }
    var layoutRenderers = { template1: renderTemplate1, template2: renderTemplate2, template3: renderTemplate3, template4: renderTemplate4 };
    function fieldEditorRow(item) {
        return '<label class="pay-slip-field-row"><input data-payslip-field-label data-id="' + esc(item.id) + '" value="' + esc(item.label) + '" aria-label="Field name"><input data-payslip-field-value data-id="' + esc(item.id) + '" value="' + esc(item.value) + '" aria-label="Field value"><button type="button" class="pay-v3-btn" data-payslip-field-remove data-id="' + esc(item.id) + '">Remove</button></label>';
    }
    function groupBlock(title, items) {
        var visible = items.filter(function (item) { return item.onSlip; });
        if (!visible.length) return '';
        return '<div class="pay-slip-field-group">' + esc(title) + '</div><div class="pay-slip-field-grid">' + visible.map(fieldEditorRow).join('') + '</div>';
    }
    function paintFields() {
        var state = layoutNow();
        var title = root.querySelector('[data-payslip-fields-title]');
        var copy = root.querySelector('[data-payslip-template-copy]');
        var pick = root.querySelector('[data-payslip-field-pick]');
        var list = root.querySelector('[data-payslip-field-list]');
        if (title) title.textContent = layoutNames[activeLayout] + ' fields';
        if (copy) copy.textContent = layoutNames[activeLayout] + ' is selected. Its fields stay separate from the other templates.';
        if (pick) {
            var hidden = state.fields.filter(function (item) { return !item.onSlip; });
            pick.innerHTML = hidden.length ? hidden.map(function (item) {
                return '<option value="' + esc(item.id) + '">' + esc(item.label || 'Untitled field') + '</option>';
            }).join('') : '<option value="">Removed fields appear here</option>';
        }
        if (!list) return;
        list.innerHTML = groupBlock('Details', state.fields.filter(function (item) { return item.group === 'detail'; }))
            + groupBlock('Earnings', state.fields.filter(function (item) { return item.group === 'earning'; }))
            + groupBlock('Deductions', state.fields.filter(function (item) { return item.group === 'deduction'; }));
    }
    function paintPaper() {
        var paper = root.querySelector('[data-payslip-paper]');
        var renderer = layoutRenderers[activeLayout] || renderTemplate1;
        if (paper) paper.innerHTML = renderer(layoutNow());
    }
    function paintLayouts() {
        root.querySelectorAll('[data-payslip-layout]').forEach(function (card) {
            card.classList.toggle('is-selected', card.getAttribute('data-payslip-layout') === activeLayout);
        });
        var logoButton = root.querySelector('[data-payslip-logo-toggle]');
        if (logoButton) {
            var logoOn = !!layoutNow().showLogo;
            logoButton.textContent = logoOn ? 'Remove logo' : 'Add logo';
            logoButton.setAttribute('aria-pressed', logoOn ? 'true' : 'false');
        }
        paintFields();
        paintPaper();
    }
    function addSelectedField() {
        var pick = root.querySelector('[data-payslip-field-pick]');
        var id = pick ? pick.value : '';
        var item = findField(layoutNow(), id);
        if (!item) {
            say('Remove a field first, then add it back from the list.');
            return;
        }
        item.onSlip = true;
        paintLayouts();
        say((item.label || 'Field') + ' is back on ' + layoutNames[activeLayout] + '.');
    }
    function pushField(group, label) {
        layoutNow().fields.push({ id: group + '-' + Date.now(), label: label, value: '', group: group, onSlip: true });
        paintLayouts();
        say(label + ' added to ' + layoutNames[activeLayout] + '.');
    }
    function addCustomField() {
        var input = root.querySelector('[data-payslip-custom-name]');
        var name = input ? input.value.trim() : '';
        if (!name) {
            say('Enter a field name to add.');
            if (input) input.focus();
            return;
        }
        if (input) input.value = '';
        pushField('detail', name);
    }
    function removeLayoutField(id) {
        var item = findField(layoutNow(), id);
        if (!item) return;
        item.onSlip = false;
        paintLayouts();
    }
    var slipBusy = false;
    function selectedIds() {
        return Array.prototype.map.call(root.querySelectorAll('[data-payslip-check]:checked'), function (box) { return box.value; }).filter(Boolean);
    }
    function allUserIds() {
        return Array.prototype.map.call(root.querySelectorAll('[data-payslip-row][data-user]'), function (row) {
            return row.getAttribute('data-user') || '';
        }).filter(Boolean);
    }
    function markGenerating(ids, label) {
        ids.forEach(function (id) {
            var row = root.querySelector('[data-payslip-row][data-user="' + id + '"]');
            var cell = row ? row.querySelector('[data-payslip-gen]') : null;
            if (cell) cell.textContent = label;
        });
    }
    function setSlipBusy(on, title, copy, ratio) {
        slipBusy = on;
        var box = root.querySelector('[data-payslip-busy]');
        var heading = root.querySelector('[data-payslip-busy-title]');
        var text = root.querySelector('[data-payslip-busy-copy]');
        var bar = root.querySelector('[data-payslip-busy-bar]');
        if (box) box.hidden = !on;
        if (heading && title) heading.textContent = title;
        if (text && copy) text.textContent = copy;
        if (bar) bar.style.width = Math.max(0, Math.min(100, Math.round((ratio || 0) * 100))) + '%';
        scope.querySelectorAll('[data-payslip-generate-all],[data-payslip-replace-all],[data-payslip-generate-selected],[data-payslip-replace-selected],[data-payslip-one-generate],[data-payslip-one-replace]').forEach(function (button) {
            button.disabled = on;
        });
    }
    function generate(ids, replace) {
        if (slipBusy) return;
        var list = (ids && ids.length) ? ids.slice() : allUserIds();
        if (!list.length) {
            say('No employees to generate.');
            return;
        }
        var batchSize = 20;
        var cursor = 0;
        var generated = 0;
        var reused = 0;
        var failed = [];
        var stopped = '';
        var title = replace ? 'Replacing payslips' : 'Saving payslips';
        function finish() {
            setSlipBusy(false);
            var summary = generated + ' generated, ' + reused + ' kept' + (failed.length ? ', ' + failed.length + ' failed' : '') + '.';
            say(stopped ? (stopped + ' ' + summary) : summary);
            if ((generated + reused) > 0 && window.HRMS_ADMIN && window.HRMS_ADMIN.renderCurrentRoute) {
                window.HRMS_ADMIN.renderCurrentRoute();
            }
        }
        function next() {
            if (cursor >= list.length) {
                finish();
                return;
            }
            var chunk = list.slice(cursor, cursor + batchSize);
            var end = cursor + chunk.length;
            setSlipBusy(true, title, 'Saving ' + (cursor + 1) + '–' + end + ' of ' + list.length + '.', cursor / list.length);
            say(title + '… ' + (cursor + 1) + '–' + end + ' of ' + list.length);
            markGenerating(chunk, replace ? 'Replacing…' : 'Generating…');
            post(root.getAttribute('data-generate-url'), { user_ids: chunk.join(','), replace: replace ? '1' : '0' }).then(function (payload) {
                var data = payload.data || {};
                generated += Number(data.generated || 0);
                reused += Number(data.reused || 0);
                var names = data.failed || [];
                if (names.length) failed = failed.concat(names);
                chunk.forEach(function (id) {
                    var row = root.querySelector('[data-payslip-row][data-user="' + id + '"]');
                    var name = row ? (row.querySelector('strong') ? row.querySelector('strong').textContent : '') : '';
                    var cell = row ? row.querySelector('[data-payslip-gen]') : null;
                    if (!cell) return;
                    cell.textContent = names.indexOf(name) >= 0 ? 'Failed' : 'Generated';
                });
                cursor = end;
                setSlipBusy(true, title, end + ' of ' + list.length + ' finished.', end / list.length);
                next();
            }).catch(function (error) {
                markGenerating(chunk, 'Not generated');
                chunk.forEach(function (id) {
                    var row = root.querySelector('[data-payslip-row][data-user="' + id + '"]');
                    var name = row ? (row.querySelector('strong') ? row.querySelector('strong').textContent : '') : '';
                    if (name) failed.push(name);
                });
                stopped = error && error.message ? error.message : 'One batch could not be saved.';
                cursor = end;
                next();
            });
        }
        next();
    }
    function post(url, extra) {
        var body = new URLSearchParams();
        body.set('run_id', root.getAttribute('data-run') || '0');
        body.set('template', root.getAttribute('data-template') || 'classic');
        var csrfName = root.getAttribute('data-csrf-name') || '';
        if (csrfName) body.set(csrfName, root.getAttribute('data-csrf-hash') || '');
        Object.keys(extra || {}).forEach(function (key) { body.set(key, extra[key]); });
        return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: body })
            .then(function (resp) { return resp.json().catch(function () { return {}; }).then(function (payload) {
                if (!resp.ok || payload.success === false) throw new Error(payload.message || 'Request failed');
                return payload;
            }); });
    }
    function filterRows() {
        var q = (root.querySelector('[data-payslip-search]') || {}).value || '';
        q = q.trim().toLowerCase();
        var mode = (root.querySelector('[data-payslip-filter]') || {}).value || '';
        var shown = 0;
        root.querySelectorAll('[data-payslip-row]').forEach(function (row) {
            var text = row.getAttribute('data-search') || '';
            var ok = (!q || text.indexOf(q) !== -1) && (!mode || text.indexOf(mode) !== -1);
            row.hidden = !ok;
            if (ok) shown++;
        });
        var empty = root.querySelector('[data-payslip-none]');
        if (empty) empty.hidden = shown !== 0;
    }
    scope.addEventListener('input', function (event) {
        var box = event.target;
        if (!box.matches('[data-payslip-field-value], [data-payslip-field-label]')) {
            filterRows();
            return;
        }
        var item = findField(layoutNow(), box.getAttribute('data-id') || '');
        if (!item) return;
        if (box.hasAttribute('data-payslip-field-label')) item.label = box.value;
        else item.value = box.value;
        paintPaper();
    });
    scope.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.matches('[data-payslip-custom-name]')) {
            event.preventDefault();
            addCustomField();
        }
    });
    scope.addEventListener('change', function (event) {
        if (event.target.matches('[data-payslip-filter]')) filterRows();
        if (event.target.matches('[data-payslip-all]')) {
            var on = event.target.checked;
            root.querySelectorAll('[data-payslip-check]').forEach(function (box) { if (!box.closest('tr').hidden) box.checked = on; });
        }
        if (event.target.matches('[data-payslip-run]')) {
            var url = new URL(window.location.href);
            url.searchParams.set('payroll_section', 'payslips');
            url.searchParams.set('run_id', event.target.value || '');
            url.hash = 'payroll';
            history.replaceState(null, '', url.pathname + url.search + url.hash);
            if (window.HRMS_ADMIN && window.HRMS_ADMIN.renderCurrentRoute) window.HRMS_ADMIN.renderCurrentRoute();
        }
    });
    function openPreview() {
        var panel = root.querySelector('[data-payslip-preview-panel]');
        if (panel) {
            panel.hidden = false;
            if (panel.scrollIntoView) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    function closePayslipMenus(except) {
        root.querySelectorAll('details.pay-slip-menu[open]').forEach(function (menu) {
            if (menu !== except) menu.open = false;
        });
    }
    scope.addEventListener('toggle', function (event) {
        var menu = event.target;
        if (!menu || !menu.classList || !menu.classList.contains('pay-slip-menu') || !menu.open) return;
        closePayslipMenus(menu);
    }, true);
    scope.addEventListener('click', function (event) {
        var openMenu = event.target.closest('details.pay-slip-menu');
        if (openMenu && event.target.closest('.pay-slip-menu button, .pay-slip-menu a')) {
            openMenu.open = false;
        } else if (!openMenu) {
            closePayslipMenus(null);
        }
        if (event.target.closest('[data-payslip-field-add]')) { addSelectedField(); return; }
        if (event.target.closest('[data-payslip-custom-add]')) { addCustomField(); return; }
        if (event.target.closest('[data-payslip-logo-toggle]')) {
            var logoState = layoutNow();
            logoState.showLogo = !logoState.showLogo;
            paintLayouts();
            say(logoState.showLogo ? 'Company logo is on ' + layoutNames[activeLayout] + '.' : 'Company logo is removed from ' + layoutNames[activeLayout] + '.');
            return;
        }
        var removeField = event.target.closest('[data-payslip-field-remove]');
        if (removeField) {
            removeLayoutField(removeField.getAttribute('data-id') || '');
            return;
        }
        var layoutCard = event.target.closest('[data-payslip-layout]');
        if (layoutCard && scope.contains(layoutCard)) {
            activeLayout = layoutCard.getAttribute('data-payslip-layout') || 'template1';
            paintLayouts();
            say(layoutNames[activeLayout] + ' selected. Its own fields are shown below.');
            return;
        }
        if (event.target.closest('[data-payslip-save-company]')) {
            var saveButton = event.target.closest('[data-payslip-save-company]');
            var templateUrl = root.getAttribute('data-template-url') || '';
            if (!saveButton || saveButton.disabled) return;
            if (saveLabelTimer) window.clearTimeout(saveLabelTimer);
            say('');
            var restoreSaveLabel = function (label) {
                saveButton.disabled = false;
                saveButton.textContent = label;
                saveLabelTimer = window.setTimeout(function () {
                    saveButton.textContent = 'Save layout';
                }, 2000);
            };
            if (!templateUrl) {
                restoreSaveLabel('Not saved');
                return;
            }
            saveButton.disabled = true;
            saveButton.textContent = 'Saving…';
            post(templateUrl, { template: activeLayout, scope: 'company' }).then(function () {
                root.setAttribute('data-template', activeLayout);
                return post(templateUrl, { template: activeLayout, scope: 'run' });
            }).then(function () {
                restoreSaveLabel('Saved');
            }).catch(function () {
                restoreSaveLabel('Not saved');
            });
            return;
        }
        var preview = event.target.closest('[data-payslip-preview]');
        if (preview) {
            var frame = root.querySelector('[data-payslip-frame]');
            var title = root.querySelector('[data-payslip-modal-title]');
            var src = root.getAttribute('data-preview-url') + '?run_id=' + encodeURIComponent(root.getAttribute('data-run') || '0')
                + '&item_id=' + encodeURIComponent(preview.getAttribute('data-item') || '0')
                + '&template=' + encodeURIComponent(root.getAttribute('data-template') || 'classic');
            if (title) title.textContent = 'Employee payslip';
            if (frame) frame.src = src;
            openPreview();
            return;
        }
        if (event.target.closest('[data-payslip-close]')) {
            var open = root.querySelector('[data-payslip-preview-panel]');
            if (open) open.hidden = true;
            return;
        }
        function showPage(name) {
            if (name === 'templates') ensureTemplates();
            root.setAttribute('data-payslip-view', name);
            var templates = root.querySelector('[data-payslip-templates]');
            var register = root.querySelector('[data-payslip-register]');
            if (templates) templates.hidden = name !== 'templates';
            if (register) register.hidden = name !== 'register';
            if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
        }
        if (slipBusy) return;
        var pageButton = event.target.closest('[data-payslip-show]');
        if (pageButton) {
            showPage(pageButton.getAttribute('data-payslip-show') || 'register');
            var shown = root.querySelector(pageButton.getAttribute('data-payslip-show') === 'templates' ? '[data-payslip-templates]' : '[data-payslip-register]');
            if (shown && shown.scrollIntoView) shown.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        if (event.target.closest('[data-payslip-generate-all]')) { generate([], false); return; }
        if (event.target.closest('[data-payslip-replace-all]')) { generate([], true); return; }
        if (event.target.closest('[data-payslip-generate-selected]')) {
            var ids = selectedIds();
            if (!ids.length) { say('Select at least one employee.'); return; }
            generate(ids, false);
            return;
        }
        if (event.target.closest('[data-payslip-replace-selected]')) {
            var replaceIds = selectedIds();
            if (!replaceIds.length) { say('Select at least one employee.'); return; }
            generate(replaceIds, true);
            return;
        }
        var one = event.target.closest('[data-payslip-one-generate]');
        if (one) { generate([one.getAttribute('data-user')], false); return; }
        var oneReplace = event.target.closest('[data-payslip-one-replace]');
        if (oneReplace) { generate([oneReplace.getAttribute('data-user')], true); return; }
        var pendingRelease = null;
        function askRelease(ids) {
            pendingRelease = ids;
            var box = root.querySelector('[data-payslip-confirm]');
            var copy = root.querySelector('[data-payslip-confirm-copy]');
            if (copy) copy.textContent = ids.length ? ('Release ' + ids.length + ' selected payslip(s) to those employees.') : 'Release every eligible generated payslip in this run.';
            if (box) box.hidden = false;
            root._pendingRelease = ids;
        }
        if (event.target.closest('[data-payslip-release-all]')) { askRelease([]); return; }
        if (event.target.closest('[data-payslip-release-selected]')) {
            var chosen = selectedIds();
            if (!chosen.length) { say('Select at least one employee.'); return; }
            askRelease(chosen);
            return;
        }
        var oneRelease = event.target.closest('[data-payslip-one-release]');
        if (oneRelease) { askRelease([oneRelease.getAttribute('data-user')]); return; }
        var confirmLayer = event.target.closest('[data-payslip-confirm]');
        if (confirmLayer && (event.target === confirmLayer || event.target.closest('[data-payslip-confirm-cancel]'))) {
            confirmLayer.hidden = true;
            return;
        }
        if (event.target.closest('[data-payslip-confirm-ok]')) {
            var confirmBox = root.querySelector('[data-payslip-confirm]');
            if (confirmBox) confirmBox.hidden = true;
            var releaseIds = root._pendingRelease || [];
            say('Releasing payslips…');
            post(root.getAttribute('data-release-url'), { user_ids: releaseIds.join(',') }).then(function (payload) {
                say(payload.message || 'Payslips released.');
                if (window.HRMS_ADMIN && window.HRMS_ADMIN.renderCurrentRoute) window.HRMS_ADMIN.renderCurrentRoute();
            }).catch(function (error) { say(error.message); });
            return;
        }
        if (event.target.closest('[data-payslip-zip-selected]')) {
            event.preventDefault();
            say('Open each payslip and choose Save as PDF in the browser print dialog.');
        }
    });
})();
</script>
