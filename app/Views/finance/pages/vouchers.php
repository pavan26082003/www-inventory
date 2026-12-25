<?php
$wsJs = '/finance_assest/js/fincore-accounting-workspace.js';
$wsJsPath = FCPATH . 'finance_assest/js/fincore-accounting-workspace.js';
if (is_file($wsJsPath)) {
    $wsJs .= '?v=' . filemtime($wsJsPath);
}
$companyName = isset($company_name) ? (string) $company_name : '';
?>
<section class="finance-page aw-page" id="accountingWorkspace"
    data-bootstrap="<?= esc(site_url('finance/accounting-workspace/bootstrap')); ?>"
    data-search="<?= esc(site_url('finance/accounting-workspace/search')); ?>"
    data-daybook="<?= esc(site_url('finance/accounting-workspace/day-book')); ?>"
    data-ledger="<?= esc(site_url('finance/accounting-workspace/ledger-vouchers')); ?>"
    data-chart="<?= esc(site_url('finance/accounting-workspace/chart')); ?>"
    data-ledgers="<?= esc(site_url('finance/accounting-workspace/ledgers')); ?>"
    data-bills="<?= esc(site_url('finance/accounting-workspace/bills')); ?>"
    data-create-group="<?= esc(site_url('finance/accounting-workspace/create-group')); ?>"
    data-create-ledger="<?= esc(site_url('finance/accounting-workspace/create-ledger')); ?>"
    data-create-subledger="<?= esc(site_url('finance/accounting-workspace/create-subledger')); ?>"
    data-preview="<?= esc(site_url('finance/accounting-workspace/preview')); ?>"
    data-save="<?= esc(site_url('finance/accounting-workspace/save')); ?>"
    data-register="<?= esc(site_url('finance/accounting-workspace/register')); ?>"
    data-approvals="<?= esc(site_url('finance/accounting-workspace/pending-approvals')); ?>"
    data-print="<?= esc(site_url('finance/accounting-workspace/print')); ?>"
    data-templates="<?= esc(site_url('finance/accounting-workspace/templates')); ?>"
    data-approve="<?= esc(site_url('finance/vouchers/approve')); ?>"
    data-reject="<?= esc(site_url('finance/vouchers/reject')); ?>"
    data-post="<?= esc(site_url('finance/vouchers/post')); ?>"
    data-voucher-show="<?= esc(site_url('finance/vouchers/show')); ?>"
    data-reports="<?= esc(site_url('finance/page/financial-reports')); ?>">
<style>
.aw-page{--aw-line:#d9dee7;--aw-text:#1f2937;--aw-muted:#6b7280;--aw-blue:#1876f2;--aw-bg:#eef1f5;color:var(--aw-text);background:var(--aw-bg);display:flex;flex-direction:column;gap:0;min-height:100%;margin:-8px;padding:0;}
.aw-page *{box-sizing:border-box;}
.aw-chrome{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:8px 12px;background:#fff;border-bottom:1px solid var(--aw-line);}
.aw-chrome .aw-search{flex:1;min-width:220px;max-width:360px;}
.aw-search input,.aw-field input,.aw-field select,.aw-field textarea,.aw-bill input,.aw-bill select,.aw-bill textarea{width:100%;border:1px solid var(--aw-line);border-radius:8px;min-height:34px;padding:6px 10px;font:inherit;background:#fff;}
.aw-actions{display:flex;gap:8px;flex-wrap:wrap;}
.aw-btn,.aw-primary{border:1px solid var(--aw-line);background:#fff;border-radius:8px;min-height:34px;padding:0 12px;cursor:pointer;font:inherit;color:var(--aw-text);}
.aw-primary,.aw-save{background:var(--aw-blue);color:#fff;border-color:var(--aw-blue);}
.aw-save{min-width:96px;font-weight:650;border-radius:8px;min-height:36px;padding:0 18px;cursor:pointer;font:inherit;}
.aw-keys{display:none !important;}
.aw-key{border:1px solid var(--aw-line);background:#fff;border-radius:12px;padding:12px;text-align:left;cursor:pointer;width:100%;margin:0 0 8px;}
.aw-key b{display:block;font-size:14px;}
.aw-key span{color:var(--aw-muted);font-size:11px;}
.aw-key.is-active,.aw-btn.is-active{border-color:var(--aw-blue);box-shadow:0 0 0 3px rgba(24,118,242,.12);color:var(--aw-blue);}
.aw-stage{padding:0;background:transparent;border:0;display:block;}
.aw-head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;padding:12px 16px;}
.aw-head h2{margin:0;font-size:18px;}
.aw-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;}
.aw-field label{display:block;font-size:11px;color:var(--aw-muted);margin-bottom:4px;font-weight:650;}
.aw-table{width:100%;border-collapse:collapse;font-size:13px;background:#fff;}
.aw-table th,.aw-table td{border-bottom:1px solid var(--aw-line);padding:8px;text-align:left;}
.aw-table input,.aw-table select{width:100%;border:0;background:transparent;font:inherit;min-height:32px;}
.aw-right{text-align:right;}
.aw-view{font-family:ui-monospace,Consolas,monospace;font-size:13px;}
.aw-view div{display:flex;justify-content:space-between;gap:8px;padding:4px 0;border-bottom:1px solid #f3f4f6;}
.aw-toast{position:fixed;right:18px;bottom:18px;background:#111827;color:#fff;padding:10px 14px;border-radius:10px;z-index:40;display:none;}
.aw-overlay{position:fixed;top:var(--finance-shell-topbar-height,56px);right:0;bottom:0;left:var(--finance-shell-sidebar-width,256px);background:rgba(32,33,36,.45);display:none;align-items:center;justify-content:center;padding:24px;z-index:30;}
.aw-overlay.is-open{display:flex;}
body.finance-sidebar-collapsed .aw-overlay{left:var(--finance-shell-sidebar-closed,64px);}
.aw-drawer{background:#fff;width:min(640px,100%);max-height:calc(100% - 8px);border-radius:12px;padding:16px;overflow:auto;border:1px solid var(--aw-line);}
.aw-overlay.is-document .aw-drawer{width:min(980px,100%);height:calc(100% - 8px);max-height:none;padding:0;overflow:hidden;display:flex;flex-direction:column;}
.aw-doc{display:flex;flex-direction:column;height:100%;min-height:0;}
.aw-doc-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 16px;border-bottom:1px solid var(--aw-line);}
.aw-doc-toolbar h3{margin:0;font-size:16px;}
.aw-doc-frame{flex:1;width:100%;min-height:0;border:0;background:#f8f9fa;}
.aw-print-themes{display:flex;flex-wrap:wrap;gap:10px;margin:12px 0;}
.aw-print-theme{width:110px;border:2px solid var(--aw-line);border-radius:10px;padding:6px;background:#fff;cursor:pointer;text-align:center;}
.aw-print-theme.is-active,.aw-print-theme:hover{border-color:#7c3aed;background:#f5f3ff;}
.aw-print-thumb{height:64px;border:1px solid #e5e7eb;border-radius:6px;background:linear-gradient(#ddd,#ddd) 8px 8px/calc(100% - 16px) 8px no-repeat,#f8fafc;margin-bottom:6px;}
.aw-print-theme small{font-size:10px;font-weight:700;color:#475569;}
.aw-hint{color:var(--aw-muted);font-size:11px;padding:8px 16px 12px;}
.aw-bill{background:#f3f5f8;min-height:calc(100vh - 170px);display:flex;flex-direction:column;}
.aw-bill-tabs{display:flex;align-items:center;gap:8px;background:#fff;border-bottom:1px solid var(--aw-line);padding:0 12px;min-height:46px;}
.aw-tab{display:inline-flex;align-items:center;gap:8px;padding:12px 4px;font-weight:700;font-size:15px;border-bottom:2px solid var(--aw-blue);}
.aw-tab-add{width:28px;height:28px;border-radius:50%;border:1px solid var(--aw-line);background:#fff;cursor:pointer;font-size:18px;line-height:1;color:#6b7280;}
.aw-bill-top{display:grid;grid-template-columns:1fr minmax(280px,340px);gap:24px;padding:18px 20px 8px;align-items:start;}
.aw-party-row{display:flex;gap:10px;flex-wrap:wrap;align-items:flex-start;}
.aw-party-row .aw-party{min-width:260px;flex:1;}
.aw-party-row .aw-phone{width:160px;}
.aw-meta{display:grid;grid-template-columns:auto minmax(160px,1fr);gap:8px 12px;align-items:center;}
.aw-meta label{margin:0;font-size:12px;color:#6b7280;text-align:right;font-weight:500;}
.aw-modes{display:flex;gap:6px;flex-wrap:wrap;padding:0 20px 10px;}
.aw-sheet{background:#fff;border-top:1px solid var(--aw-line);border-bottom:1px solid var(--aw-line);overflow:auto;}
.aw-sheet table{min-width:980px;}
.aw-sheet thead th{font-size:11px;letter-spacing:.04em;color:#6b7280;font-weight:700;background:#fafbfc;border-bottom:1px solid var(--aw-line);padding:10px 8px;white-space:nowrap;}
.aw-sheet td{border-right:1px solid #f0f2f5;vertical-align:middle;padding:4px 6px;}
.aw-sheet td:last-child,.aw-sheet th:last-child{border-right:0;}
.aw-sheet input,.aw-sheet select{border:0;background:transparent;min-height:36px;padding:4px 6px;border-radius:0;}
.aw-sheet .aw-num{text-align:right;}
.aw-row-tools{width:36px;color:#9ca3af;text-align:center;}
.aw-del{border:0;background:transparent;cursor:pointer;color:#9ca3af;font-size:16px;}
.aw-add-row{border:0;background:transparent;color:var(--aw-blue);font-weight:700;cursor:pointer;padding:10px 16px;font:inherit;}
.aw-sheet-foot{display:flex;justify-content:space-between;align-items:center;padding:4px 16px 8px;background:#fff;border-bottom:1px solid var(--aw-line);}
.aw-totals{display:flex;gap:28px;color:#111;font-size:13px;}
.aw-totals b{font-weight:700;margin-left:10px;}
.aw-bill-extra{display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start;padding:16px 20px 24px;}
.aw-ghost{border:1px dashed #cdd3dd;background:#f7f8fa;color:#6b7280;border-radius:8px;min-height:40px;padding:0 14px;cursor:pointer;font:inherit;}
.aw-pay{display:flex;flex-direction:column;gap:6px;min-width:160px;}
.aw-pay label{font-size:12px;color:#6b7280;}
.aw-desc{flex:1;min-width:220px;}
.aw-bill-bar{position:sticky;bottom:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 16px;background:#fff;border-top:1px solid var(--aw-line);z-index:5;}
.aw-bill-bar-sp{flex:1;}
.aw-muted{color:var(--aw-muted);font-size:12px;}
.aw-filters{display:flex;gap:8px;flex-wrap:wrap;padding:12px 16px;align-items:center;}
.aw-filters input,.aw-filters select{min-height:34px;border:1px solid var(--aw-line);border-radius:8px;padding:6px 10px;}
.aw-status{display:inline-flex;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#eef2ff;color:#3730a3;}
.aw-status.posted{background:#ecfdf5;color:#047857;}
.aw-status.draft{background:#f3f4f6;color:#4b5563;}
.aw-status.pending_approval{background:#fff7ed;color:#c2410c;}
.aw-status.approved{background:#eff6ff;color:#1d4ed8;}
.aw-status.reversed,.aw-status.rejected{background:#fef2f2;color:#b91c1c;}
.aw-approval-card{background:#fff;border:1px solid var(--aw-line);border-radius:12px;padding:16px;margin:12px 16px;}
.aw-approval-card h3{margin:0 0 8px;}
.aw-approval-actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;}
@media (max-width: 860px) {
  .aw-bill-top,.aw-grid{grid-template-columns:1fr;}
  .aw-meta{grid-template-columns:1fr;}
  .aw-meta label{text-align:left;}
}
</style>

<div class="aw-chrome">
    <div class="aw-search"><input type="search" data-aw-search placeholder="Search masters, vouchers and transactions...  Ctrl+K"></div>
    <div class="aw-actions">
        <button class="aw-btn" type="button" data-aw-open="goto">Go To</button>
        <button class="aw-btn" type="button" data-aw-open="type">Change Voucher Type</button>
        <button class="aw-btn" type="button" data-aw-print>Print</button>
        <button class="aw-btn" type="button" data-aw-export>Export</button>
    </div>
    <span class="aw-muted"><span data-aw-company><?= esc($companyName ?: 'Current company'); ?></span> · <span data-aw-date></span></span>
</div>

<div class="aw-keys" data-aw-keys hidden></div>
<div class="aw-stage" data-aw-stage></div>
<div class="aw-toast" data-aw-toast></div>

<div class="aw-overlay" data-aw-overlay="search"><div class="aw-drawer" data-aw-search-panel></div></div>
<div class="aw-overlay" data-aw-overlay="goto"><div class="aw-drawer" data-aw-goto-panel></div></div>
<div class="aw-overlay" data-aw-overlay="type"><div class="aw-drawer" data-aw-type-panel></div></div>
<div class="aw-overlay" data-aw-overlay="master"><div class="aw-drawer" data-aw-master-panel></div></div>
<div class="aw-overlay" data-aw-overlay="view"><div class="aw-drawer" data-aw-view-panel></div></div>
<div class="aw-overlay" data-aw-overlay="print"><div class="aw-drawer" data-aw-print-panel></div></div>
<script src="<?= esc($wsJs); ?>"></script>
</section>
