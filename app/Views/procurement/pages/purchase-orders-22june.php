<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$finance = isset($finance_handoffs) && is_array($finance_handoffs) ? $finance_handoffs : array();
$pos = isset($purchase_orders) && is_array($purchase_orders) ? $purchase_orders : array();

$generatedHandoffIds = array();
$totalValue = 0;
$sentCount = 0;
$failedCount = 0;
$pendingCount = 0;

foreach ($pos as $poRow) {
    if (!empty($poRow['finance_handoff_id'])) {
        $generatedHandoffIds[(int)$poRow['finance_handoff_id']] = true;
    }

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

$ready = array();
$seenReady = array();
foreach ($finance as $handoff) {
    $handoffId = isset($handoff['id']) ? (int)$handoff['id'] : 0;
    $status = strtolower((string)($handoff['finance_status'] ?? ''));
    if ($handoffId > 0 && $status === 'approved' && empty($generatedHandoffIds[$handoffId]) && empty($seenReady[$handoffId])) {
        $ready[] = $handoff;
        $seenReady[$handoffId] = true;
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
.po-workspace{display:grid;gap:20px;max-width:100%}
.po-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;padding:24px 26px;border:1px solid var(--proc-border,#e2e8f0);border-radius:18px;background:linear-gradient(180deg,#fff 0%,#f8fafc 100%);box-shadow:0 1px 2px rgba(15,23,42,.04)}
.po-hero h2{margin:6px 0 8px;font-size:26px;font-weight:700;letter-spacing:-.03em;color:var(--proc-text,#0f172a)}
.po-hero p{margin:0;color:var(--proc-muted,#64748b);max-width:760px;line-height:1.6;font-size:14px}
.po-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:11px;text-transform:uppercase;letter-spacing:.14em;font-weight:700;color:var(--proc-accent,#2563eb)}
.po-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.po-kpi{padding:16px 18px;border:1px solid var(--proc-border,#e2e8f0);border-radius:14px;background:var(--proc-surface,#fff);box-shadow:0 1px 2px rgba(15,23,42,.03)}
.po-kpi span{display:block;color:var(--proc-muted,#64748b);font-size:12px;font-weight:600}
.po-kpi strong{display:block;margin-top:8px;font-size:24px;color:var(--proc-text,#0f172a);font-weight:700;letter-spacing:-.02em}
.po-grid{display:grid;grid-template-columns:minmax(280px,.85fr) minmax(0,1.35fr);gap:18px;align-items:start}
.po-panel{border:1px solid var(--proc-border,#e2e8f0);border-radius:16px;background:var(--proc-surface,#fff);overflow:hidden;box-shadow:0 1px 2px rgba(15,23,42,.04)}
.po-panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:18px 20px;border-bottom:1px solid var(--proc-border,#e2e8f0);background:#fcfdff}
.po-panel-title{font-size:16px;font-weight:700;color:var(--proc-text,#0f172a)}
.po-panel-subtitle{font-size:12px;color:var(--proc-muted,#64748b);margin-top:4px;line-height:1.45}
.po-list{display:grid;gap:12px;padding:16px}
.po-ready-card{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px;align-items:center;padding:16px;border:1px solid var(--proc-border,#e2e8f0);border-radius:14px;background:linear-gradient(180deg,#fff,#f8fafc)}
.po-ready-card strong{display:block;color:var(--proc-text,#0f172a);font-weight:700;font-size:14px}
.po-ready-card p{margin:6px 0 0;color:var(--proc-muted,#64748b);font-size:13px;line-height:1.45}
.po-meta{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}
.po-chip{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 11px;border-radius:999px;border:1px solid var(--proc-border,#e2e8f0);font-size:11px;font-weight:700;color:var(--proc-text,#334155);background:#fff;white-space:nowrap}
.po-chip.green{border-color:#bbf7d0;background:#f0fdf4;color:#166534}
.po-chip.amber{border-color:#fde68a;background:#fffbeb;color:#92400e}
.po-chip.red{border-color:#fecaca;background:#fef2f2;color:#991b1b}
.po-chip.blue{border-color:#bfdbfe;background:#eff6ff;color:#1d4ed8}
.po-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end}
.po-btn{border:1px solid var(--proc-border,#d1d5db);background:#fff;color:var(--proc-text,#0f172a);height:36px;padding:0 14px;border-radius:10px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:7px;transition:.15s ease}
.po-btn:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(15,23,42,.08)}
.po-btn.primary{background:var(--proc-accent,#2563eb);border-color:var(--proc-accent,#2563eb);color:#fff}
.po-btn.ghost{background:transparent}
.po-btn:disabled{opacity:.62;cursor:not-allowed;transform:none;box-shadow:none}
.po-table-wrap{overflow:auto}
.po-table{width:100%;border-collapse:separate;border-spacing:0}
.po-table th{padding:12px 14px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--proc-muted,#64748b);border-bottom:1px solid var(--proc-border,#e2e8f0);background:#f8fafc;white-space:nowrap;font-weight:700}
.po-table td{padding:14px;border-bottom:1px solid var(--proc-border,#eef2f7);vertical-align:middle;color:var(--proc-text,#0f172a);font-size:13px}
.po-table td small{display:block;margin-top:4px;color:var(--proc-muted,#64748b);font-size:12px}
.po-table tbody tr:hover{background:#fafcff}
.po-empty{padding:36px 24px;text-align:center;color:var(--proc-muted,#64748b)}
.po-empty strong{display:block;color:var(--proc-text,#0f172a);margin-bottom:8px;font-size:15px}
.po-modal{position:fixed;inset:0;background:rgba(15,23,42,.52);display:none;align-items:center;justify-content:center;padding:20px;z-index:9999}
.po-modal.is-open{display:flex}
.po-dialog{width:min(980px,100%);max-height:92vh;overflow:auto;background:var(--proc-surface,#fff);border-radius:18px;border:1px solid var(--proc-border,#e2e8f0);box-shadow:0 24px 70px rgba(15,23,42,.28)}
.po-dialog-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;padding:20px 22px;border-bottom:1px solid var(--proc-border,#e2e8f0);position:sticky;top:0;background:#fff;z-index:2}
.po-dialog-head h3{margin:4px 0 0;font-size:22px;font-weight:700}
.po-dialog-body{padding:22px}
.po-document{border:1px solid var(--proc-border,#e2e8f0);border-radius:16px;overflow:hidden;background:#fff;color:#0f172a}
.po-doc-top{display:flex;justify-content:space-between;gap:16px;padding:24px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#fff}
.po-doc-top span{display:block;color:#94a3b8;font-size:11px;letter-spacing:.12em;text-transform:uppercase;font-weight:700}
.po-doc-top strong{display:block;margin-top:6px;font-size:24px;font-weight:700}
.po-doc-section{padding:20px}
.po-doc-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin-bottom:18px}
.po-doc-party{padding:16px;border:1px solid #e2e8f0;border-radius:14px;background:#f8fafc}
.po-doc-party label{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.1em;color:#64748b;font-weight:700;margin-bottom:8px}
.po-doc-party strong{display:block;font-size:15px;line-height:1.35}
.po-doc-party p{margin:8px 0 0;font-size:13px;color:#475569;line-height:1.55}
.po-doc-facts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:18px}
.po-doc-fact{padding:12px 14px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc}
.po-doc-fact span{display:block;font-size:10px;color:#64748b;text-transform:uppercase;letter-spacing:.06em;font-weight:700}
.po-doc-fact strong{display:block;margin-top:6px;font-size:13px;line-height:1.35}
.po-doc-terms{margin-top:18px;padding:16px;border:1px solid #e2e8f0;border-radius:14px;background:#f8fafc}
.po-doc-terms h4{margin:0 0 12px;font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:#64748b}
.po-doc-terms dl{display:grid;grid-template-columns:160px 1fr;gap:10px 14px;margin:0}
.po-doc-terms dt{font-size:12px;color:#64748b;font-weight:600}
.po-doc-terms dd{margin:0;font-size:13px;font-weight:600;color:#0f172a}
.po-doc-notes{margin-top:14px;padding:14px 16px;border:1px dashed #d1d5db;border-radius:12px;background:#fff}
.po-toast{position:fixed;right:18px;bottom:18px;background:#0f172a;color:#fff;border-radius:12px;padding:12px 14px;z-index:10000;box-shadow:0 18px 50px rgba(15,23,42,.28);max-width:360px;font-size:13px;display:none}
.po-toast.show{display:block}
.po-toast.error{background:#991b1b}
.po-toast.success{background:#166534}
.po-notice{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:14px 16px;border:1px solid #fde68a;border-radius:14px;background:#fffbeb;color:#92400e}
.po-notice strong{display:block;color:#78350f;margin-bottom:4px}
.po-notice span{display:block;font-size:13px;line-height:1.5}
.po-status-group{display:flex;flex-wrap:wrap;gap:6px}
.po-mobile-card{display:none}
@media(max-width:1100px){.po-grid,.po-kpis{grid-template-columns:1fr 1fr}.po-doc-facts{grid-template-columns:1fr 1fr}}
@media(max-width:900px){
.po-grid{grid-template-columns:1fr}
.po-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
.po-desktop-table{display:none}
.po-mobile-card{display:grid;gap:12px;padding:16px}
.po-mobile-item{padding:16px;border:1px solid var(--proc-border,#e2e8f0);border-radius:14px;background:#fff}
.po-mobile-item-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:12px}
.po-mobile-item h4{margin:0;font-size:15px;font-weight:700}
.po-mobile-item p{margin:4px 0 0;font-size:12px;color:#64748b}
.po-mobile-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:12px 0}
.po-mobile-grid div{padding:10px 12px;border-radius:10px;background:#f8fafc;border:1px solid #eef2f7}
.po-mobile-grid span{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:#64748b;font-weight:700}
.po-mobile-grid strong{display:block;margin-top:4px;font-size:13px}
}
@media(max-width:760px){
.po-hero,.po-panel-head,.po-ready-card,.po-doc-top{flex-direction:column;align-items:flex-start}
.po-ready-card{grid-template-columns:1fr}
.po-kpis,.po-doc-facts,.po-doc-grid{grid-template-columns:1fr}
.po-doc-terms dl{grid-template-columns:1fr}
.po-actions{justify-content:flex-start;width:100%}
.po-btn{flex:1}
}
@media print{body *{visibility:hidden!important}.po-modal.is-open,.po-modal.is-open *{visibility:visible!important}.po-modal{position:absolute;inset:0;background:#fff;padding:0}.po-dialog{box-shadow:none;border:0;max-height:none;width:100%}.po-dialog-head,.po-dialog .po-actions{display:none!important}.po-dialog-body{padding:0}.po-document{border:0;border-radius:0}}
</style>

<div class="po-workspace" data-po-page="purchase-orders">
    <div class="po-hero">
        <div>
            <span class="po-eyebrow">Purchase Orders</span>
            <h2>Professional PO Generation</h2>
            <p>Generate one clean purchase order after finance approval, email it to the vendor with Accept/Reject links, and send it to Inventory only after vendor acceptance.</p>
        </div>
        <div class="po-actions">
            <button class="po-btn ghost" type="button" onclick="if(window.procRefreshCurrentPage){window.procRefreshCurrentPage();}else{window.location.reload();}">Refresh</button>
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
                    <div class="po-panel-title">Ready for PO</div>
                    <div class="po-panel-subtitle">Approved finance handoffs without existing PO</div>
                </div>
                <span class="po-chip green"><?= count($ready); ?> ready</span>
            </div>

            <?php if (empty($ready)): ?>
                <div class="po-empty">
                    <strong>No pending PO generation</strong>
                    <span>Finance-approved handoffs will appear here only until a PO is created.</span>
                </div>
            <?php else: ?>
                <div class="po-list">
                    <?php foreach ($ready as $r): ?>
                        <article class="po-ready-card">
                            <div>
                                <strong><?= proc_safe($r['handoff_no'] ?? ('FH-' . (int)$r['id'])); ?></strong>
                                <p><?= proc_safe($r['request_no'] ?? 'Request'); ?> · <?= proc_safe($r['vendor_name'] ?? 'Vendor not mapped'); ?></p>
                                <div class="po-meta">
                                    <span class="po-chip green">Finance approved</span>
                                    <span class="po-chip">Quote: <?= proc_safe($r['quotation_no'] ?? '-'); ?></span>
                                    <span class="po-chip">Amount: <?= proc_money($r['amount'] ?? ($r['total_amount'] ?? 0)); ?></span>
                                </div>
                            </div>
                            <div class="po-actions">
                                <button class="po-btn primary" onclick="procGeneratePo(this, <?= (int)$r['id']; ?>)" type="button">Generate PO</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="po-panel">
            <div class="po-panel-head">
                <div>
                    <div class="po-panel-title">PO Register</div>
                    <div class="po-panel-subtitle">Generated purchase orders, vendor email status, and inventory sync</div>
                </div>
                <span class="po-chip"><?= count($pos); ?> records</span>
            </div>

            <?php if (empty($pos)): ?>
                <div class="po-empty">
                    <strong>No purchase orders generated</strong>
                    <span>Generate a PO from an approved finance handoff to start the register.</span>
                </div>
            <?php else: ?>
                <div class="po-desktop-table po-table-wrap">
                    <table class="po-table">
                        <thead>
                            <tr>
                                <th>PO / Date</th>
                                <th>Request / Vendor</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Delivery</th>
                                <th style="text-align:right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pos as $po): ?>
                                <?php
                                $vendorStatus = strtolower((string)($po['vendor_send_status'] ?? 'pending'));
                                $acceptStatus = strtolower((string)($po['vendor_accept_status'] ?? 'pending'));
                                $acceptClass = $acceptStatus === 'accepted' ? 'green' : ($acceptStatus === 'rejected' ? 'red' : 'amber');
                                $statusClass = $vendorStatus === 'sent' ? 'green' : ($vendorStatus === 'failed' ? 'red' : 'amber');
                                $emailError = trim((string)($po['vendor_email_last_error'] ?? ($po['last_email_error'] ?? '')));
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= proc_safe($po['po_no'] ?? '-'); ?></strong>
                                        <small><?= proc_safe($po['po_date'] ?? '-'); ?> · Quote <?= proc_safe($po['quotation_no'] ?? '-'); ?></small>
                                    </td>
                                    <td>
                                        <strong><?= proc_safe($po['request_no'] ?? '-'); ?></strong>
                                        <small><?= proc_safe($po['vendor_name'] ?? '-'); ?> · <?= proc_safe($po['email'] ?? 'No email'); ?></small>
                                    </td>
                                    <td>
                                        <strong><?= proc_money($po['total_amount'] ?? 0); ?></strong>
                                        <small>Tax <?= proc_money($po['tax_amount'] ?? 0); ?></small>
                                    </td>
                                    <td>
                                        <div class="po-status-group">
                                            <span class="po-chip blue"><?= proc_safe(proc_label($po['po_status'] ?? 'generated')); ?></span>
                                            <span class="po-chip <?= $statusClass; ?>">Email <?= proc_safe(proc_label($po['vendor_send_status'] ?? 'pending')); ?></span>
                                            <span class="po-chip <?= $acceptClass; ?>"><?= proc_safe(proc_label($po['vendor_accept_status'] ?? 'pending')); ?></span>
                                            <span class="po-chip">Inv <?= proc_safe(proc_label($po['inventory_send_status'] ?? 'pending')); ?></span>
                                        </div>
                                        <?php if ($vendorStatus === 'failed' && $emailError !== ''): ?>
                                            <small style="color:#991b1b" title="<?= proc_safe($emailError); ?>"><?= proc_safe(strlen($emailError) > 90 ? substr($emailError, 0, 90) . '...' : $emailError); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= proc_safe($po['expected_delivery_date'] ?? '-'); ?></strong>
                                        <small><?= proc_safe($po['delivery_warehouse_name'] ?? 'No warehouse'); ?></small>
                                    </td>
                                    <td style="text-align:right">
                                        <div class="po-actions">
                                            <button class="po-btn" type="button" onclick="procViewPo(<?= (int)$po['id']; ?>)">Preview</button>
                                            <button class="po-btn" type="button" onclick="procPrintPo(<?= (int)$po['id']; ?>)">Print</button>
                                            <button class="po-btn primary" type="button" onclick="procResendPoEmail(this, <?= (int)$po['id']; ?>)">Resend</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="po-mobile-card">
                    <?php foreach ($pos as $po): ?>
                        <?php
                        $vendorStatus = strtolower((string)($po['vendor_send_status'] ?? 'pending'));
                        $acceptStatus = strtolower((string)($po['vendor_accept_status'] ?? 'pending'));
                        $acceptClass = $acceptStatus === 'accepted' ? 'green' : ($acceptStatus === 'rejected' ? 'red' : 'amber');
                        $statusClass = $vendorStatus === 'sent' ? 'green' : ($vendorStatus === 'failed' ? 'red' : 'amber');
                        ?>
                        <article class="po-mobile-item">
                            <div class="po-mobile-item-top">
                                <div>
                                    <h4><?= proc_safe($po['po_no'] ?? '-'); ?></h4>
                                    <p><?= proc_safe($po['request_no'] ?? '-'); ?> · <?= proc_safe($po['vendor_name'] ?? '-'); ?></p>
                                </div>
                                <strong><?= proc_money($po['total_amount'] ?? 0); ?></strong>
                            </div>
                            <div class="po-status-group">
                                <span class="po-chip blue"><?= proc_safe(proc_label($po['po_status'] ?? 'generated')); ?></span>
                                <span class="po-chip <?= $statusClass; ?>">Email <?= proc_safe(proc_label($po['vendor_send_status'] ?? 'pending')); ?></span>
                                <span class="po-chip <?= $acceptClass; ?>"><?= proc_safe(proc_label($po['vendor_accept_status'] ?? 'pending')); ?></span>
                            </div>
                            <div class="po-mobile-grid">
                                <div><span>Delivery</span><strong><?= proc_safe($po['expected_delivery_date'] ?? '-'); ?></strong></div>
                                <div><span>Warranty</span><strong><?php $wm = (int)($po['warranty_months'] ?? 0); echo $wm > 0 ? proc_safe($wm . ' months') : '-'; ?></strong></div>
                                <div><span>Payment</span><strong><?= proc_safe($po['payment_terms'] ?? ($po['quotation_payment_terms'] ?? '-')); ?></strong></div>
                                <div><span>Inventory</span><strong><?= proc_safe(proc_label($po['inventory_send_status'] ?? 'pending')); ?></strong></div>
                            </div>
                            <div class="po-actions">
                                <button class="po-btn" type="button" onclick="procViewPo(<?= (int)$po['id']; ?>)">Preview</button>
                                <button class="po-btn" type="button" onclick="procPrintPo(<?= (int)$po['id']; ?>)">Print</button>
                                <button class="po-btn primary" type="button" onclick="procResendPoEmail(this, <?= (int)$po['id']; ?>)">Resend</button>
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
    create: '<?= rtrim($site('procurement/purchase-orders/create'), '/'); ?>',
    email: '<?= rtrim($site('procurement/purchase-orders/email'), '/'); ?>'
};

function procPoNotify(message, type){
    if (window.procToast) {
        if (type === 'error') {
            window.procToast.error(message);
        } else if (type === 'success') {
            window.procToast.success(message);
        } else {
            window.procToast.info(message);
        }
        return;
    }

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
    return fetch(url, {
        method: 'POST',
        headers: {'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'},
        credentials: 'same-origin'
    }).then(function(response){
        return response.json().catch(function(){ return {success:false, message:'Server returned an invalid response.'}; });
    });
}

function procButtonBusy(button, busyText){
    if(!button){ return function(){}; }
    var oldText = button.textContent;
    button.disabled = true;
    button.textContent = busyText || 'Processing...';
    return function(){ button.disabled = false; button.textContent = oldText; };
}

function procGeneratePo(button, handoffId){
    if(!handoffId){ procPoNotify('Invalid finance handoff.', 'error'); return; }
    var done = procButtonBusy(button, 'Generating...');
    procPoPost(window.procPoRoutes.create + '/' + handoffId).then(function(res){
        procPoNotify(res.message || (res.success ? 'PO generated.' : 'Unable to generate PO.'), res.success ? 'success' : 'error');
        if(res.success){
            if (typeof window.procRefreshCurrentPage === 'function') {
                window.procRefreshCurrentPage();
            }
        }
    }).catch(function(){
        procPoNotify('Network error while generating PO.', 'error');
    }).finally(done);
}

function procResendPoEmail(button, poId){
    if(!poId){ procPoNotify('Invalid purchase order.', 'error'); return; }
    var done = procButtonBusy(button, 'Sending...');
    procPoPost(window.procPoRoutes.email + '/' + poId).then(function(res){
        procPoNotify(res.message || (res.success ? 'Email sent.' : 'Unable to send email.'), res.success ? 'success' : 'error');
        if(res.success){
            if (typeof window.procRefreshCurrentPage === 'function') {
                window.procRefreshCurrentPage();
            }
        }
    }).catch(function(){
        procPoNotify('Network error while sending email.', 'error');
    }).finally(done);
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
            '<td style="text-align:right">' + procPoQty(item.ordered_qty) + '</td>'+
            '<td>' + procPoText(item.uom) + '</td>'+
            '<td style="text-align:right">' + procPoMoney(item.unit_price) + '</td>'+
            '<td style="text-align:right">' + procPoTaxRate(item.tax_rate) + '</td>'+
            '<td style="text-align:right">' + procPoMoney(item.tax_amount) + '</td>'+
            '<td style="text-align:right"><strong>' + procPoMoney(item.line_total) + '</strong></td>'+
            '</tr>';
    });
    if(!rows){
        rows = '<tr><td colspan="9" style="text-align:center;color:#64748b;padding:20px">No line items available</td></tr>';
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
            '<div><span>Purchase Order</span><strong>'+procPoText(po.po_no)+'</strong><div style="margin-top:6px;font-size:13px;color:#cbd5e1">'+procPoText(po.sourcing_title)+'</div></div>'+
            '<div style="text-align:right"><span>Grand Total</span><strong>'+procPoMoney(po.total_amount)+'</strong></div>'+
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
            '<div class="po-table-wrap"><table class="po-table"><thead><tr><th>#</th><th>Code</th><th>Description</th><th style="text-align:right">Qty</th><th>UOM</th><th style="text-align:right">Rate</th><th style="text-align:right">Tax %</th><th style="text-align:right">Tax</th><th style="text-align:right">Amount</th></tr></thead><tbody>'+rows+'</tbody></table></div>'+
            '<div style="display:flex;justify-content:flex-end;margin-top:16px"><table style="width:320px;max-width:100%;border-collapse:collapse;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden"><tr><td style="padding:12px 14px;color:#64748b">Subtotal</td><td style="padding:12px 14px;text-align:right;font-weight:700">'+procPoMoney(po.subtotal_amount)+'</td></tr><tr><td style="padding:12px 14px;color:#64748b">Tax</td><td style="padding:12px 14px;text-align:right;font-weight:700">'+procPoMoney(po.tax_amount)+'</td></tr><tr><td style="padding:14px;border-top:1px solid #d1d5db;font-weight:800;background:#fff">Grand Total</td><td style="padding:14px;border-top:1px solid #d1d5db;text-align:right;font-weight:800;background:#fff">'+procPoMoney(po.total_amount)+'</td></tr></table></div>'+
            '<div class="po-doc-terms"><h4>Commercial Terms</h4><dl><dt>Payment Terms</dt><dd>'+procPoText(paymentTerms)+'</dd><dt>Delivery Terms</dt><dd>'+procPoText(deliveryTerms)+'</dd><dt>Delivery Lead Time</dt><dd>'+deliveryLead+'</dd><dt>Expected Delivery</dt><dd>'+procPoText(po.expected_delivery_date)+'</dd><dt>Warranty</dt><dd>'+procPoWarranty(po.warranty_months)+'</dd></dl></div>'+
            (notes ? '<div class="po-doc-notes"><strong style="display:block;margin-bottom:6px;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#64748b">Special Instructions</strong><div style="font-size:13px;line-height:1.6;color:#334155">'+procPoText(notes)+'</div></div>' : '')+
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
