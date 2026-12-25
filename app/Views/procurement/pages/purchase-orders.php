<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$pos = isset($purchase_orders) && is_array($purchase_orders) ? $purchase_orders : array();
$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}
$hasInventory = !empty($has_inventory);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}

$totalValue = 0;
$sentCount = 0;
$failedCount = 0;
$pendingCount = 0;

foreach ($pos as $poRow) {
    $totalValue += isset($poRow['total_amount']) ? (float)$poRow['total_amount'] : 0;
    $mailStatus = strtolower((string)($poRow['vendor_send_status'] ?? 'pending'));
    if ($mailStatus === 'sent') {
        $sentCount++;
    } elseif ($mailStatus === 'failed') {
        $failedCount++;
    } else {
        $pendingCount++;
    }
}

$site = function ($path) {
    if (function_exists('site_url')) {
        return site_url($path);
    }
    return '/' . ltrim($path, '/');
};

$poJson = json_encode($pos, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>

<style>
.po-workspace,
.po-modal,
.po-toast{
--po-card:var(--card,#fff);
--po-bg:var(--bg,#f6f8fb);
--po-text:var(--text,#0f172a);
--po-muted:var(--muted,#64748b);
--po-line:var(--line,#e2e8f0);
--po-line-soft:color-mix(in srgb,var(--po-line) 72%,var(--po-card));
--po-brand:var(--brand,#25346f);
--po-brand2:var(--brand2,#0ea5e9);
--po-green:var(--green,#16a34a);
--po-red:var(--red,#dc2626);
--po-amber:var(--amber,#d97706);
--po-shadow:var(--shadow,0 1px 2px rgba(15,23,42,.04));
--po-soft:color-mix(in srgb,var(--po-card) 92%,var(--po-bg));
--po-softer:color-mix(in srgb,var(--po-card) 84%,var(--po-bg));
--po-overlay:color-mix(in srgb,var(--po-text) 54%,transparent);
--po-doc-top-bg:color-mix(in srgb,var(--po-text) 92%,#000);
--po-doc-top-text:#f8fafc;
--po-doc-top-muted:color-mix(in srgb,var(--po-doc-top-text) 72%,transparent)
}
.po-workspace *{box-sizing:border-box}
.po-workspace{
width:100%;max-width:1440px;margin:0 auto;display:grid;gap:14px;padding:0;overflow:hidden;color:var(--po-text)
}
.po-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:16px 18px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-card);box-shadow:var(--po-shadow)}
.po-hero h2{margin:4px 0 5px;font-size:22px;line-height:1.18;font-weight:620;letter-spacing:-.02em;color:var(--po-text)}
.po-hero p{margin:0;color:var(--po-muted);max-width:820px;line-height:1.48;font-size:13px}
.po-eyebrow{display:inline-flex;align-items:center;gap:7px;font-size:10px;text-transform:uppercase;letter-spacing:.12em;font-weight:700;color:var(--po-brand)}
.po-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;min-width:0}
.po-kpi{min-width:0;padding:13px 14px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-card);box-shadow:var(--po-shadow)}
.po-kpi span{display:block;color:var(--po-muted);font-size:11px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.po-kpi strong{display:block;margin-top:7px;font-size:22px;line-height:1.05;color:var(--po-text);font-weight:650;letter-spacing:-.02em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.po-grid{display:grid;grid-template-columns:1fr;gap:14px;align-items:start;min-width:0}
.po-panel{min-width:0;border:1px solid var(--po-line);border-radius:8px;background:var(--po-card);overflow:hidden;box-shadow:var(--po-shadow)}
.po-panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:13px 15px;border-bottom:1px solid var(--po-line);background:var(--po-soft)}
.po-panel-title{font-size:15px;font-weight:620;color:var(--po-text);line-height:1.25}
.po-panel-subtitle{font-size:12px;color:var(--po-muted);margin-top:3px;line-height:1.35}
.po-list{display:grid;gap:9px;padding:12px}
.po-ready-card{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:center;padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-card)}
.po-ready-card strong{display:block;color:var(--po-text);font-weight:620;font-size:13px;line-height:1.35;overflow-wrap:anywhere}
.po-ready-card p{margin:4px 0 0;color:var(--po-muted);font-size:12px;line-height:1.4;overflow-wrap:anywhere}
.po-meta{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;min-width:0}
.po-chip{display:inline-flex;align-items:center;gap:5px;min-height:24px;padding:3px 8px;border-radius:5px;border:1px solid var(--po-line);font-size:10.5px;font-weight:650;color:var(--po-text);background:var(--po-card);line-height:1.15;white-space:normal;overflow-wrap:anywhere}
.po-chip.green{color:var(--po-green);background:color-mix(in srgb,var(--po-green) 10%,var(--po-card));border-color:color-mix(in srgb,var(--po-green) 28%,var(--po-line))}
.po-chip.amber{color:var(--po-amber);background:color-mix(in srgb,var(--po-amber) 10%,var(--po-card));border-color:color-mix(in srgb,var(--po-amber) 28%,var(--po-line))}
.po-chip.red{color:var(--po-red);background:color-mix(in srgb,var(--po-red) 9%,var(--po-card));border-color:color-mix(in srgb,var(--po-red) 26%,var(--po-line))}
.po-chip.blue{color:var(--po-brand2);background:color-mix(in srgb,var(--po-brand2) 10%,var(--po-card));border-color:color-mix(in srgb,var(--po-brand2) 28%,var(--po-line))}
.po-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap;justify-content:flex-end;min-width:0}
.po-btn{border:1px solid var(--po-line);background:var(--po-card);color:var(--po-text);min-height:32px;padding:7px 11px;border-radius:6px;font-size:11.5px;font-weight:620;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;line-height:1.15;transition:background .15s ease,border-color .15s ease,box-shadow .15s ease,transform .15s ease;white-space:nowrap}
.po-btn:hover{background:var(--po-soft);transform:translateY(-1px);box-shadow:0 6px 14px color-mix(in srgb,var(--po-text) 10%,transparent)}
.po-btn.primary{background:var(--po-brand);border-color:var(--po-brand);color:#fff}
.po-btn.primary:hover{background:color-mix(in srgb,var(--po-brand) 88%,#fff);filter:none}
.po-btn.ghost{background:transparent}
.po-btn:disabled{opacity:.62;cursor:not-allowed;transform:none;box-shadow:none}
.po-register-list{display:grid;gap:9px;padding:12px;min-width:0}
.po-register-card{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:start;padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-card);min-width:0}
.po-register-main{min-width:0;max-width:100%}
.po-register-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;min-width:0}
.po-register-top > div{min-width:0}
.po-register-top strong{display:block;color:var(--po-text);font-weight:620;font-size:13px;line-height:1.35;overflow-wrap:anywhere}
.po-register-top small{display:block;margin-top:3px;color:var(--po-muted);font-size:11px;line-height:1.35;overflow-wrap:anywhere}
.po-register-amount{color:var(--po-text);font-size:14px;font-weight:650;line-height:1.2;white-space:nowrap;flex:0 0 auto}
.po-register-card p{margin:6px 0 0;color:var(--po-muted);font-size:12px;line-height:1.4;overflow-wrap:anywhere}
.po-register-meta{display:flex;flex-wrap:wrap;gap:8px 14px;margin-top:8px;font-size:11px;line-height:1.35;color:var(--po-muted)}
.po-register-meta span{min-width:0;overflow-wrap:anywhere}
.po-register-meta strong{color:var(--po-text);font-weight:620}
.po-register-card .po-status-group{margin-top:8px}
.po-register-card .po-error-text{display:block;margin-top:8px;font-size:11px;line-height:1.35;overflow-wrap:anywhere}
.po-register-card .po-actions{align-self:center}
.po-doc-table-wrap{width:100%;max-width:100%;overflow-x:auto;overflow-y:hidden;-webkit-overflow-scrolling:touch;scrollbar-width:thin}
.po-doc-table-wrap .po-table{width:100%;border-collapse:separate;border-spacing:0;table-layout:fixed;min-width:0}
.po-table{width:100%;border-collapse:separate;border-spacing:0;table-layout:fixed;min-width:0}
.po-table th{padding:10px 11px;text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:var(--po-muted);border-bottom:1px solid var(--po-line);background:var(--po-soft);font-weight:700;line-height:1.25;white-space:normal}
.po-table td{padding:11px;border-bottom:1px solid var(--po-line-soft);vertical-align:middle;color:var(--po-text);font-size:12px;line-height:1.35;overflow-wrap:anywhere}
.po-table td strong{font-weight:620;overflow-wrap:anywhere}
.po-table td small{display:block;margin-top:3px;color:var(--po-muted);font-size:11px;line-height:1.35;overflow-wrap:anywhere}
.po-table tbody tr:hover{background:var(--po-softer)}
.po-doc-table-wrap .po-table th:nth-child(1){width:6%}
.po-doc-table-wrap .po-table th:nth-child(2){width:12%}
.po-doc-table-wrap .po-table th:nth-child(3){width:24%}
.po-doc-table-wrap .po-table th:nth-child(4){width:8%}
.po-doc-table-wrap .po-table th:nth-child(5){width:8%}
.po-doc-table-wrap .po-table th:nth-child(6){width:12%}
.po-doc-table-wrap .po-table th:nth-child(7){width:8%}
.po-doc-table-wrap .po-table th:nth-child(8){width:10%}
.po-doc-table-wrap .po-table th:nth-child(9){width:12%}
.po-table .po-num{text-align:right}
.po-empty{padding:28px 18px;text-align:center;color:var(--po-muted)}
.po-empty strong{display:block;color:var(--po-text);margin-bottom:6px;font-size:14px;font-weight:620}
.po-notice{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid color-mix(in srgb,var(--po-amber) 30%,var(--po-line));border-radius:8px;background:color-mix(in srgb,var(--po-amber) 10%,var(--po-card));color:var(--po-amber)}
.po-notice strong{display:block;color:var(--po-amber);margin-bottom:3px;font-size:13px;font-weight:650}
.po-notice span{display:block;font-size:12px;line-height:1.45}
.po-error-text{color:var(--po-red)}
.po-status-group{display:flex;flex-wrap:wrap;gap:5px;align-items:center}
.po-modal{position:fixed;inset:0;background:var(--po-overlay);display:none;align-items:center;justify-content:center;padding:16px;z-index:9999;overflow:hidden}
.po-modal.is-open{display:flex}
.po-dialog{width:min(1000px,100%);max-height:92vh;display:flex;flex-direction:column;overflow:hidden;background:var(--po-card);border-radius:8px;border:1px solid var(--po-line);box-shadow:var(--po-shadow)}
.po-dialog-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:15px 16px;border-bottom:1px solid var(--po-line);background:var(--po-card);z-index:2;flex:0 0 auto}
.po-dialog-head h3{margin:3px 0 0;font-size:20px;font-weight:620;line-height:1.2;color:var(--po-text)}
.po-dialog-body{padding:14px;overflow:auto;min-height:0}
.po-document{border:1px solid var(--po-line);border-radius:8px;overflow:hidden;background:var(--po-card);color:var(--po-text)}
.po-doc-top{display:flex;justify-content:space-between;gap:14px;padding:18px 20px;background:var(--po-doc-top-bg);color:var(--po-doc-top-text)}
.po-doc-top span{display:block;color:var(--po-doc-top-muted);font-size:10px;letter-spacing:.1em;text-transform:uppercase;font-weight:700}
.po-doc-top strong{display:block;margin-top:5px;font-size:22px;font-weight:650;line-height:1.15;overflow-wrap:anywhere;color:var(--po-doc-top-text)}
.po-doc-subtitle{margin-top:6px;font-size:13px;color:var(--po-doc-top-muted)}
.po-doc-grand{text-align:right}
.po-doc-section{padding:16px}
.po-doc-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px}
.po-doc-party{padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-soft);min-width:0}
.po-doc-party label{display:block;font-size:9px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted);font-weight:700;margin-bottom:6px}
.po-doc-party strong{display:block;font-size:14px;line-height:1.3;overflow-wrap:anywhere;color:var(--po-text)}
.po-doc-party p{margin:6px 0 0;font-size:12px;color:var(--po-muted);line-height:1.45;overflow-wrap:anywhere}
.po-doc-facts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:12px}
.po-doc-fact{padding:10px;border:1px solid var(--po-line);border-radius:6px;background:var(--po-soft);min-width:0}
.po-doc-fact span{display:block;font-size:9px;color:var(--po-muted);text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.po-doc-fact strong{display:block;margin-top:5px;font-size:12px;line-height:1.3;overflow-wrap:anywhere;color:var(--po-text)}
.po-doc-terms{margin-top:12px;padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-soft)}
.po-doc-terms h4{margin:0 0 9px;font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted)}
.po-doc-terms dl{display:grid;grid-template-columns:150px 1fr;gap:8px 12px;margin:0}
.po-doc-terms dt{font-size:12px;color:var(--po-muted);font-weight:600}
.po-doc-terms dd{margin:0;font-size:12px;font-weight:620;color:var(--po-text);overflow-wrap:anywhere}
.po-doc-notes{margin-top:10px;padding:12px;border:1px dashed var(--po-line);border-radius:8px;background:var(--po-card)}
.po-doc-notes-label{display:block;margin-bottom:6px;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted)}
.po-doc-notes-text{font-size:13px;line-height:1.6;color:var(--po-text)}
.po-doc-totals{display:flex;justify-content:flex-end;margin-top:16px}
.po-doc-totals-table{width:320px;max-width:100%;border-collapse:collapse;border:1px solid var(--po-line);border-radius:12px;overflow:hidden}
.po-doc-totals-table td{padding:12px 14px;color:var(--po-text)}
.po-doc-totals-table .muted{color:var(--po-muted)}
.po-doc-totals-table .total-row td{border-top:1px solid var(--po-line);font-weight:800;background:var(--po-soft)}
.po-doc-empty td{text-align:center;color:var(--po-muted);padding:20px}
.po-doc-totals-table .value{font-weight:700}
.po-toast{position:fixed;right:16px;bottom:16px;background:var(--po-text);color:var(--po-card);border-radius:8px;padding:11px 13px;z-index:10000;box-shadow:var(--po-shadow);max-width:min(360px,calc(100vw - 32px));font-size:12px;line-height:1.4;display:none;border:1px solid var(--po-line)}
.po-toast.show{display:block}
.po-toast.error{background:color-mix(in srgb,var(--po-red) 88%,#000);color:#fff;border-color:color-mix(in srgb,var(--po-red) 60%,#000)}
.po-toast.success{background:color-mix(in srgb,var(--po-green) 82%,#000);color:#fff;border-color:color-mix(in srgb,var(--po-green) 55%,#000)}
html[data-proc-theme="dark"] .po-workspace .po-btn.primary,
html[data-proc-theme="dark"] .po-modal .po-btn.primary{color:#111;background:color-mix(in srgb,var(--po-card) 88%,#fff);border-color:color-mix(in srgb,var(--po-card) 88%,#fff)}
html[data-proc-theme="dark"] .po-workspace .po-btn.primary:hover,
html[data-proc-theme="dark"] .po-modal .po-btn.primary:hover{background:#fff;border-color:#fff}
@media(max-width:1180px){.po-kpi strong{font-size:20px}}
@media(max-width:860px){
.po-workspace{gap:12px}
.po-hero{padding:14px}
.po-hero h2{font-size:19px}
.po-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.po-kpi{padding:11px 12px}
.po-kpi strong{font-size:18px}
.po-panel-head{align-items:flex-start;flex-direction:column}
.po-panel-head>.po-chip{align-self:flex-start}
.po-ready-card,.po-register-card{grid-template-columns:1fr;gap:10px}
.po-ready-card .po-actions,.po-register-card .po-actions{justify-content:flex-start;align-self:stretch;width:100%}
.po-register-top{flex-direction:column;gap:6px}
.po-register-amount{align-self:flex-start}
.po-btn{min-height:30px;padding:6px 9px;font-size:11px}
.po-doc-grid,.po-doc-facts{grid-template-columns:1fr 1fr}
.po-doc-top{flex-direction:column;align-items:flex-start}
.po-doc-grand{text-align:left}
}
@media(max-width:560px){
.po-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
.po-chip{font-size:10px;padding:3px 6px}
.po-actions{justify-content:flex-start;width:100%}
.po-actions .po-btn{flex:1 1 auto;min-width:86px}
.po-modal{padding:10px}
.po-dialog{max-height:94vh}
.po-dialog-head{padding:12px;flex-direction:column;align-items:flex-start}
.po-dialog-body{padding:10px}
.po-doc-section{padding:12px}
.po-doc-grid,.po-doc-facts{grid-template-columns:1fr}
.po-doc-terms dl{grid-template-columns:1fr}
}
@media print{
body *{visibility:hidden!important}
.po-modal.is-open,.po-modal.is-open *{visibility:visible!important}
.po-modal{position:absolute;inset:0;background:#fff;padding:0;overflow:visible}
.po-dialog{box-shadow:none;border:0;max-height:none;width:100%;display:block;overflow:visible;background:#fff}
.po-dialog-head,.po-dialog .po-actions{display:none!important}
.po-dialog-body{padding:0;overflow:visible}
.po-document{border:0;border-radius:0;background:#fff;color:#0f172a}
.po-doc-top{background:#111827;color:#fff}
.po-doc-party,.po-doc-fact,.po-doc-terms{background:#f8fafc;border-color:#e2e8f0}
.po-doc-party label,.po-doc-fact span,.po-doc-terms h4,.po-doc-terms dt,.po-doc-notes-label{color:#64748b}
.po-doc-party p,.po-doc-party strong,.po-doc-fact strong,.po-doc-terms dd,.po-doc-notes-text{color:#0f172a}
.po-table th{background:#f8fafc;color:#64748b;border-color:#e2e8f0}
.po-table td{color:#0f172a;border-color:#eef2f7}
.po-doc-totals-table{border-color:#e2e8f0}
.po-doc-totals-table .total-row td{background:#fff;border-color:#d1d5db}
.po-table{min-width:0}
}
</style>

<div class="po-workspace" data-po-page="purchase-orders">
    <div class="po-hero">
        <div>
            <span class="po-eyebrow">Purchase Orders</span>
            <h2>Purchase Order Management</h2>
            <p><?php if ($hasFinance && $hasInventory): ?>
                Full ERP mode: Finance approves → PO emails vendor → accepted POs sync to Inventory.
            <?php elseif ($hasFinance && !$hasInventory): ?>
                Finance connected (no Inventory): Finance approves awards. Create GRNs under <strong>Goods Received</strong> after vendor acceptance, then continue final invoices.
            <?php elseif (!$hasFinance && $hasInventory): ?>
                Inventory connected (no Finance): awarding a quotation creates the PO and emails the vendor automatically. Accepted POs sync to Inventory.
            <?php else: ?>
                Procurement-only: awarding a quotation creates the PO and emails the vendor automatically. Record GRNs and settle invoices inside Procurement.
            <?php endif; ?></p>
        </div>
    </div>

    <div class="po-kpis">
        <div class="po-kpi"><span>Total POs</span><strong><?= count($pos); ?></strong></div>
        <div class="po-kpi"><span>Total Value</span><strong><?= proc_money($totalValue); ?></strong></div>
        <div class="po-kpi"><span>Vendor Emails Sent</span><strong><?= (int)$sentCount; ?></strong></div>
        <div class="po-kpi"><span>Email Action Needed</span><strong><?= (int)($failedCount + $pendingCount); ?></strong></div>
    </div>

    <?php if ($failedCount > 0): ?>
        <div class="po-notice">
            <div>
                <strong>Email setup needs attention</strong>
                <span>Purchase orders are generated safely, but the mail server rejected one or more vendor emails. Configure SMTP in CodeIgniter email settings, then use Resend Email.</span>
            </div>
            <span class="po-chip amber"><?= (int)$failedCount; ?> failed</span>
        </div>
    <?php endif; ?>

    <div class="po-grid">
        <section class="po-panel">
            <div class="po-panel-head">
                <div>
                    <div class="po-panel-title">PO Register</div>
                    <div class="po-panel-subtitle"><?= $hasFinance
                        ? 'Auto-generated on Finance approval — emailed to vendor and saved to document vault'
                        : 'Created when a quotation is awarded — emailed to vendor automatically (no Finance step)'; ?></div>
                </div>
                <span class="po-chip"><?= count($pos); ?> records</span>
            </div>

            <?php if (empty($pos)): ?>
                <div class="po-empty">
                    <strong>No purchase orders yet</strong>
                    <span><?= $hasFinance
                        ? 'When Finance approves a handoff, the PO appears here automatically and is emailed to the vendor.'
                        : 'Award a quotation under Quotations — the PO is created and emailed to the vendor automatically.'; ?></span>
                </div>
            <?php else: ?>
                <div class="po-register-list">
                    <?php foreach ($pos as $po): ?>
                        <?php
                        $vendorStatus = strtolower((string)($po['vendor_send_status'] ?? 'pending'));
                        $acceptStatus = strtolower((string)($po['vendor_accept_status'] ?? 'pending'));
                        $acceptClass = $acceptStatus === 'accepted' ? 'green' : ($acceptStatus === 'rejected' ? 'red' : 'amber');
                        $statusClass = $vendorStatus === 'sent' ? 'green' : ($vendorStatus === 'failed' ? 'red' : 'amber');
                        $emailError = trim((string)($po['vendor_email_last_error'] ?? ($po['last_email_error'] ?? '')));
                        ?>
                        <article class="po-register-card">
                            <div class="po-register-main">
                                <div class="po-register-top">
                                    <div>
                                        <strong><?= proc_safe($po['po_no'] ?? '-'); ?></strong>
                                        <small><?= proc_safe($po['po_date'] ?? '-'); ?> · Quote <?= proc_safe($po['quotation_no'] ?? '-'); ?></small>
                                    </div>
                                    <div class="po-register-amount"><?= proc_money($po['total_amount'] ?? 0); ?></div>
                                </div>
                                <p><?= proc_safe($po['request_no'] ?? '-'); ?> · <?= proc_safe($po['vendor_name'] ?? '-'); ?> · <?= proc_safe($po['email'] ?? 'No email'); ?></p>
                                <div class="po-status-group">
                                    <span class="po-chip <?= $statusClass; ?>"><?= $vendorStatus === 'sent' ? 'Email Sent' : ($vendorStatus === 'failed' ? 'Email Failed' : 'Email Pending'); ?></span>
                                    <span class="po-chip <?= $acceptClass; ?>"><?= $acceptStatus === 'accepted' ? 'Vendor Accepted' : ($acceptStatus === 'rejected' ? 'Vendor Rejected' : 'Awaiting Vendor'); ?></span>
                                </div>
                                <div class="po-register-meta">
                                    <span>Delivery: <strong><?= proc_safe($po['expected_delivery_date'] ?? '-'); ?></strong></span>
                                    <span>Tax: <strong><?= proc_money($po['tax_amount'] ?? 0); ?></strong></span>
                                    <span>Warehouse: <strong><?= proc_safe($po['delivery_warehouse_name'] ?? 'No warehouse'); ?></strong></span>
                                </div>
                                <?php if ($vendorStatus === 'failed' && $emailError !== ''): ?>
                                    <small class="po-error-text" title="<?= proc_safe($emailError); ?>"><?= proc_safe(strlen($emailError) > 120 ? substr($emailError, 0, 120) . '...' : $emailError); ?></small>
                                <?php endif; ?>
                            </div>
                            <div class="po-actions">
                                <button class="po-btn" type="button" onclick="procViewPo(<?= (int)$po['id']; ?>)">Preview</button>
                                <button class="po-btn" type="button" onclick="procPrintPo(<?= (int)$po['id']; ?>)">Print</button>
                                <?php if (!$hasInventory && strtolower((string)($po['vendor_accept_status'] ?? '')) === 'accepted'): ?>
                                    <?php if (!empty($po['local_grn_no'])): ?>
                                        <span class="po-chip green" title="Recorded <?= proc_safe($po['local_grn_date'] ?? ''); ?>">GRN <?= proc_safe($po['local_grn_no']); ?></span>
                                    <?php else: ?>
                                        <button class="po-btn" type="button" onclick="(function(){ var nav=document.querySelector('.proc-nav-item[data-page=\'goods-received\']'); if(nav){ nav.click(); } })();">Create GRN →</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if (strtolower((string)($po['vendor_accept_status'] ?? '')) !== 'accepted'): ?>
                                    <button class="po-btn primary" type="button" onclick="procResendPoEmail(this, <?= (int)$po['id']; ?>)">Resend</button>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<div class="po-modal" id="poPreviewModal" aria-hidden="true">
    <div class="po-dialog" role="dialog" aria-modal="true" aria-labelledby="poPreviewTitle">
        <div class="po-dialog-head">
            <div>
                <span class="po-eyebrow">Purchase Order Preview</span>
                <h3 id="poPreviewTitle">PO Details</h3>
            </div>
            <div class="po-actions">
                <button class="po-btn" type="button" onclick="window.print()">Print</button>
                <button class="po-btn" type="button" onclick="procClosePoModal()">Close</button>
            </div>
        </div>
        <div class="po-dialog-body" id="poPreviewContent"></div>
    </div>
</div>
<div class="po-toast" id="poToast"></div>

<script>
window.procPoRows = <?= $poJson ?: '[]'; ?>;
window.procPoMap = {};
(window.procPoRows || []).forEach(function(row){ window.procPoMap[parseInt(row.id, 10)] = row; });
window.procPoRoutes = {
    email: '<?= rtrim($site('procurement/purchase-orders/email'), '/'); ?>',
    recordGrn: '<?= rtrim($site('procurement/purchase-orders/record-grn'), '/'); ?>'
};

function procPoNotify(message, type){
    var toast = document.getElementById('poToast');
    if(!toast){ return; }
    toast.textContent = message || '';
    toast.className = 'po-toast show' + (type ? ' ' + type : '');
    clearTimeout(window.procPoToastTimer);
    window.procPoToastTimer = setTimeout(function(){ toast.className = 'po-toast'; }, 3600);
}

function procPoText(value){
    if(value === null || value === undefined || value === ''){ return '-'; }
    return String(value).replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]; });
}

function procPoMoney(value){
    var number = parseFloat(value || 0);
    return '₹' + number.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function procPoQty(value){
    var number = parseFloat(value || 0);
    return number.toLocaleString('en-IN', {maximumFractionDigits: 3});
}

function procPoPost(url){
    if (typeof window.procAuthUrl === 'function') {
        url = window.procAuthUrl(url);
    } else if (window.location && window.location.search) {
        var q = String(window.location.search || '').replace(/^\?/, '');
        if (q) {
            url += (String(url).indexOf('?') >= 0 ? '&' : '?') + q;
        }
    }
    return fetch(url, {
        method: 'POST',
        headers: {'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'},
        credentials: 'same-origin'
    }).then(function(response){
        return response.text().then(function(text){
            try {
                return JSON.parse(text);
            } catch (e) {
                return {success:false, message: text ? String(text).substring(0, 180) : 'Server returned an invalid response.'};
            }
        });
    });
}

function procButtonBusy(button, busyText){
    if(!button){ return function(){}; }
    var oldText = button.textContent;
    button.disabled = true;
    button.textContent = busyText || 'Processing...';
    return function(){ button.disabled = false; button.textContent = oldText; };
}

function procResendPoEmail(button, poId){
    if(!poId){ procPoNotify('Invalid purchase order.', 'error'); return; }
    var done = procButtonBusy(button, 'Sending...');
    procPoPost(window.procPoRoutes.email + '/' + poId).then(function(res){
        procPoNotify(res.message || (res.success ? 'Email sent.' : 'Unable to send email.'), res.success ? 'success' : 'error');
        if(res.success){ setTimeout(function(){ window.location.reload(); }, 900); }
    }).catch(function(){
        procPoNotify('Network error while sending email.', 'error');
    }).finally(done);
}

function procRecordLocalGrn(button, poId){
    if(!poId){ procPoNotify('Invalid purchase order.', 'error'); return; }
    var askGrn = (window.ErpDialog && ErpDialog.prompt)
        ? ErpDialog.prompt('GRN number (leave blank to auto-generate)', '')
        : Promise.resolve(window.prompt('GRN number (leave blank to auto-generate)', ''));
    askGrn.then(function(grnNo){
        if(grnNo === null){ return; }
        var askRemarks = (window.ErpDialog && ErpDialog.prompt)
            ? ErpDialog.prompt('Remarks (optional)', '')
            : Promise.resolve(window.prompt('Remarks (optional)', ''));
        return askRemarks.then(function(remarks){
            if(remarks === null){ return; }
            var done = procButtonBusy(button, 'Saving...');
            var fd = new FormData();
            fd.append('grn_no', grnNo);
            fd.append('grn_date', new Date().toISOString().slice(0,10));
            fd.append('remarks', remarks || '');
            fetch((window.procPoRoutes.recordGrn || '') + '/' + poId, {
                method: 'POST',
                body: fd,
                headers: {'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'},
                credentials: 'same-origin'
            }).then(function(r){ return r.json().catch(function(){ return {success:false, message:'Invalid response'}; }); })
            .then(function(res){
                procPoNotify(res.message || (res.success ? 'GRN recorded.' : 'Unable to record GRN.'), res.success ? 'success' : 'error');
                if(res.success){ setTimeout(function(){ window.location.reload(); }, 900); }
            }).catch(function(){ procPoNotify('Network error while recording GRN.', 'error'); })
            .finally(done);
        });
    });
}

function procPoLabel(value){
    if(value === null || value === undefined || value === ''){ return '-'; }
    return String(value).replace(/_/g, ' ').replace(/\b\w/g, function(m){ return m.toUpperCase(); });
}

function procPoWarranty(months){
    var n = parseInt(months || 0, 10);
    if(!n){ return '-'; }
    if(n % 12 === 0){
        var years = n / 12;
        return years + ' year' + (years > 1 ? 's' : '');
    }
    return n + ' month' + (n > 1 ? 's' : '');
}

function procPoTaxRate(value){
    var n = parseFloat(value || 0);
    if(!n){ return '-'; }
    return n.toLocaleString('en-IN', {maximumFractionDigits: 2}) + '%';
}

function procBuildPoDocumentHtml(po){
    var rows = '';
    (po.items || []).forEach(function(item, index){
        rows += '<tr>'+
            '<td>' + (index + 1) + '</td>'+
            '<td>' + procPoText(item.item_code) + '</td>'+
            '<td><strong>' + procPoText(item.item_name) + '</strong></td>'+
            '<td class="po-num">' + procPoQty(item.ordered_qty) + '</td>'+
            '<td>' + procPoText(item.uom) + '</td>'+
            '<td class="po-num">' + procPoMoney(item.unit_price) + '</td>'+
            '<td class="po-num">' + procPoTaxRate(item.tax_rate) + '</td>'+
            '<td class="po-num">' + procPoMoney(item.tax_amount) + '</td>'+
            '<td class="po-num"><strong>' + procPoMoney(item.line_total) + '</strong></td>'+
            '</tr>';
    });
    if(!rows){
        rows = '<tr class="po-doc-empty"><td colspan="9">No line items available</td></tr>';
    }

    var paymentTerms = po.payment_terms || po.quotation_payment_terms || '-';
    var deliveryTerms = po.delivery_terms || '-';
    var deliveryDays = parseInt(po.delivery_days || 0, 10);
    var deliveryLead = deliveryDays > 0 ? (deliveryDays + ' day' + (deliveryDays > 1 ? 's' : '')) : '-';
    var shipTo = procPoText(po.delivery_warehouse_name);
    var shipAddress = procPoText(po.delivery_address);
    var notes = (po.quotation_notes || '').trim();

    return '<div class="po-document">'+
        '<div class="po-doc-top">'+
            '<div><span>Purchase Order</span><strong>'+procPoText(po.po_no)+'</strong><div class="po-doc-subtitle">'+procPoText(po.sourcing_title)+'</div></div>'+
            '<div class="po-doc-grand"><span>Grand Total</span><strong>'+procPoMoney(po.total_amount)+'</strong></div>'+
        '</div>'+
        '<div class="po-doc-section">'+
            '<div class="po-doc-grid">'+
                '<div class="po-doc-party"><label>Vendor</label><strong>'+procPoText(po.legal_entity_name || po.vendor_name)+'</strong><p>Email: '+procPoText(po.email)+'<br>Phone: '+procPoText(po.phone)+'<br>GSTIN: '+procPoText(po.gstin)+'</p></div>'+
                '<div class="po-doc-party"><label>Ship To</label><strong>'+shipTo+'</strong><p>'+(shipAddress !== '-' ? shipAddress : 'Delivery location not specified')+'</p></div>'+
            '</div>'+
            '<div class="po-doc-facts">'+
                '<div class="po-doc-fact"><span>Request No</span><strong>'+procPoText(po.request_no)+'</strong></div>'+
                '<div class="po-doc-fact"><span>Quotation</span><strong>'+procPoText(po.quotation_no)+'</strong></div>'+
                '<div class="po-doc-fact"><span>PO Date</span><strong>'+procPoText(po.po_date)+'</strong></div>'+
                '<div class="po-doc-fact"><span>Required Date</span><strong>'+procPoText(po.required_date)+'</strong></div>'+
                '<div class="po-doc-fact"><span>Expected Delivery</span><strong>'+procPoText(po.expected_delivery_date)+'</strong></div>'+
                '<div class="po-doc-fact"><span>Delivery Lead</span><strong>'+deliveryLead+'</strong></div>'+
                '<div class="po-doc-fact"><span>Warranty</span><strong>'+procPoWarranty(po.warranty_months)+'</strong></div>'+
                '<div class="po-doc-fact"><span>Status</span><strong>'+procPoLabel(po.po_status)+'</strong></div>'+
            '</div>'+
            '<div class="po-doc-table-wrap"><table class="po-table"><thead><tr><th>#</th><th>Code</th><th>Description</th><th class="po-num">Qty</th><th>UOM</th><th class="po-num">Rate</th><th class="po-num">Tax %</th><th class="po-num">Tax</th><th class="po-num">Amount</th></tr></thead><tbody>'+rows+'</tbody></table></div>'+
            '<div class="po-doc-totals"><table class="po-doc-totals-table"><tr><td class="muted">Subtotal</td><td class="po-num value">'+procPoMoney(po.subtotal_amount)+'</td></tr><tr><td class="muted">Tax</td><td class="po-num value">'+procPoMoney(po.tax_amount)+'</td></tr><tr class="total-row"><td>Grand Total</td><td class="po-num">'+procPoMoney(po.total_amount)+'</td></tr></table></div>'+
            '<div class="po-doc-terms"><h4>Commercial Terms</h4><dl><dt>Payment Terms</dt><dd>'+procPoText(paymentTerms)+'</dd><dt>Delivery Terms</dt><dd>'+procPoText(deliveryTerms)+'</dd><dt>Delivery Lead Time</dt><dd>'+deliveryLead+'</dd><dt>Expected Delivery</dt><dd>'+procPoText(po.expected_delivery_date)+'</dd><dt>Warranty</dt><dd>'+procPoWarranty(po.warranty_months)+'</dd></dl></div>'+
            (notes ? '<div class="po-doc-notes"><span class="po-doc-notes-label">Special Instructions</span><div class="po-doc-notes-text">'+procPoText(notes)+'</div></div>' : '')+
        '</div></div>';
}

function procViewPo(poId){
    var po = window.procPoMap[parseInt(poId, 10)];
    if(!po){ procPoNotify('PO details not found on this page.', 'error'); return; }

    document.getElementById('poPreviewTitle').textContent = po.po_no || 'PO Details';
    document.getElementById('poPreviewContent').innerHTML = procBuildPoDocumentHtml(po);
    document.getElementById('poPreviewModal').classList.add('is-open');
    document.getElementById('poPreviewModal').setAttribute('aria-hidden', 'false');
}

function procPrintPo(poId){
    procViewPo(poId);
    setTimeout(function(){ window.print(); }, 180);
}

function procClosePoModal(){
    var modal = document.getElementById('poPreviewModal');
    if(modal){ modal.classList.remove('is-open'); modal.setAttribute('aria-hidden', 'true'); }
}

if(!window.procPoKeyHandlerAttached){
    window.procPoKeyHandlerAttached = true;
    document.addEventListener('keydown', function(event){
        if(event.key === 'Escape'){ procClosePoModal(); }
    });
}

var procPoModalEl = document.getElementById('poPreviewModal');
if(procPoModalEl && !procPoModalEl.dataset.bound){
    procPoModalEl.dataset.bound = '1';
    procPoModalEl.addEventListener('click', function(event){
        if(event.target === this){ procClosePoModal(); }
    });
}
</script>
