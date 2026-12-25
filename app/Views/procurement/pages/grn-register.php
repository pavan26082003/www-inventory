<?php include __DIR__ . '/_helpers.php'; ?>
<?php
use App\Models\Procurement\ProcurementGoodsReceivedModel;

$procUser = isset($procurement_user) && is_array($procurement_user) ? $procurement_user : array();
$hasInventory = !empty($has_inventory);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}

$grnModel = new ProcurementGoodsReceivedModel();
$screen = (!$hasInventory) ? $grnModel->screenData($procUser) : array(
    'available' => false,
    'awaiting' => array(),
    'grns' => array(),
    'summary' => array('awaiting' => 0, 'grns' => 0),
);
$grns = isset($screen['grns']) && is_array($screen['grns']) ? $screen['grns'] : array();
$summary = isset($screen['summary']) && is_array($screen['summary']) ? $screen['summary'] : array();

if (!function_exists('proc_grn_reg_qty')) {
    function proc_grn_reg_qty($value)
    {
        return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    }
}
?>
<style>
.grn-reg{--ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--card:#fff;--accent:#0f766e;--soft:#f0fdfa;padding:4px 2px 28px}
.grn-reg-hero{display:flex;justify-content:space-between;gap:16px;align-items:flex-end;margin-bottom:18px}
.grn-reg-eyebrow{display:block;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);font-weight:700;margin-bottom:6px}
.grn-reg-hero h2{margin:0;font-size:28px;line-height:1.15;color:var(--ink)}
.grn-reg-hero p{margin:8px 0 0;color:var(--muted);max-width:68ch;line-height:1.55}
.grn-reg-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:18px;max-width:420px}
.grn-reg-kpi{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px 16px}
.grn-reg-kpi span{display:block;color:var(--muted);font-size:12px;margin-bottom:6px}
.grn-reg-kpi strong{font-size:22px;color:var(--ink)}
.grn-reg-panel{background:var(--card);border:1px solid var(--line);border-radius:16px;overflow:hidden}
.grn-reg-head{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:16px 18px;border-bottom:1px solid var(--line);background:linear-gradient(180deg,var(--soft),#fff)}
.grn-reg-title{font-weight:700;color:var(--ink)}
.grn-reg-sub{color:var(--muted);font-size:12px;margin-top:4px}
.grn-reg-chip{display:inline-flex;align-items:center;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:700;border:1px solid var(--line);background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.grn-reg-card{padding:16px 18px;border-bottom:1px solid var(--line)}
.grn-reg-card:last-child{border-bottom:0}
.grn-reg-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.grn-reg-card strong{display:block;color:var(--ink);font-size:15px}
.grn-reg-card small,.grn-reg-card p{color:var(--muted);font-size:12px;margin:4px 0 0;line-height:1.45}
.grn-reg-meta{display:flex;flex-wrap:wrap;gap:10px 14px;margin-top:10px;color:var(--muted);font-size:12px}
.grn-reg-meta strong{display:inline;font-size:12px;color:var(--ink)}
.grn-reg-lines{width:100%;border-collapse:collapse;margin-top:12px;font-size:12px}
.grn-reg-lines th,.grn-reg-lines td{padding:8px 6px;border-bottom:1px solid var(--line);text-align:left}
.grn-reg-lines th{color:var(--muted);font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
.grn-reg-lines th.num,.grn-reg-lines td.num{text-align:right;font-variant-numeric:tabular-nums}
.grn-reg-empty{padding:36px 18px;text-align:center;color:var(--muted)}
.grn-reg-empty strong{display:block;color:var(--ink);margin-bottom:6px}
.grn-reg-blocked{padding:28px;border:1px dashed var(--line);border-radius:16px;background:#fff;color:var(--muted)}
.grn-reg-btn{border:1px solid var(--line);background:#fff;color:var(--ink);border-radius:10px;padding:8px 12px;font:inherit;font-weight:700;cursor:pointer}
.grn-reg-btn.primary{background:var(--accent);border-color:var(--accent);color:#fff}
@media (max-width:720px){.grn-reg-kpis{grid-template-columns:1fr;max-width:none}.grn-reg-hero{flex-direction:column;align-items:flex-start}}
</style>

<div class="grn-reg" data-grn-page="grn-register">
    <?php if ($hasInventory): ?>
        <div class="grn-reg-blocked">
            <strong style="display:block;color:#0f172a;margin-bottom:8px;">Inventory is connected</strong>
            Goods receipt stays in Inventory for this brand. Local GRN Register is only for workspaces without Inventory.
        </div>
    <?php else: ?>
        <div class="grn-reg-hero">
            <div>
                <span class="grn-reg-eyebrow">Goods Received</span>
                <h2>GRN Register</h2>
                <p>
                    All internal goods receipt notes stored in Procurement when Inventory is not connected.
                    Use these GRNs on return requests (PRN). They are not emailed to the vendor.
                </p>
            </div>
            <button class="grn-reg-btn primary" type="button" data-proc-go-page="goods-received">+ Create GRN</button>
        </div>

        <div class="grn-reg-kpis">
            <div class="grn-reg-kpi"><span>GRNs stored</span><strong><?= (int) ($summary['grns'] ?? count($grns)); ?></strong></div>
            <div class="grn-reg-kpi"><span>Awaiting receipt</span><strong><?= (int) ($summary['awaiting'] ?? 0); ?></strong></div>
        </div>

        <section class="grn-reg-panel">
            <div class="grn-reg-head">
                <div>
                    <div class="grn-reg-title">Stored GRNs</div>
                    <div class="grn-reg-sub">Newest first · linked to PO for returns</div>
                </div>
                <span class="grn-reg-chip"><?= count($grns); ?> records</span>
            </div>

            <?php if (empty($grns)): ?>
                <div class="grn-reg-empty">
                    <strong>No GRNs stored yet</strong>
                    <span>Create a GRN from the GRN page after vendor-accepted goods arrive.</span>
                    <div style="margin-top:14px;">
                        <button class="grn-reg-btn primary" type="button" data-proc-go-page="goods-received">Go to GRN</button>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($grns as $grn): ?>
                    <?php
                    $grnItems = isset($grn['items']) && is_array($grn['items']) ? $grn['items'] : array();
                    $grnItemCount = (int) ($grn['item_count'] ?? count($grnItems));
                    ?>
                    <article class="grn-reg-card">
                        <div class="grn-reg-top">
                            <div>
                                <strong><?= proc_safe($grn['grn_no'] ?? '-'); ?></strong>
                                <small><?= proc_safe($grn['grn_date'] ?? '-'); ?> · PO <?= proc_safe($grn['po_no'] ?? '-'); ?></small>
                            </div>
                            <span class="grn-reg-chip">Internal</span>
                        </div>
                        <p><?= proc_safe($grn['vendor_name'] ?? '-'); ?><?php if (!empty($grn['vendor_email'])): ?> · <?= proc_safe($grn['vendor_email']); ?><?php endif; ?></p>
                        <div class="grn-reg-meta">
                            <span>Items: <strong><?= $grnItemCount; ?></strong></span>
                            <span>Received qty: <strong><?= proc_safe(proc_grn_reg_qty($grn['received_qty'] ?? 0)); ?></strong></span>
                            <?php if (!empty($grn['request_no'])): ?>
                                <span>Request: <strong><?= proc_safe($grn['request_no']); ?></strong></span>
                            <?php endif; ?>
                            <?php if (!empty($grn['invoice_no'])): ?>
                                <span>Invoice: <strong><?= proc_safe($grn['invoice_no']); ?></strong></span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($grnItems)): ?>
                            <table class="grn-reg-lines">
                                <thead>
                                    <tr><th>Item</th><th class="num">Ordered</th><th class="num">Received</th><th>UOM</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($grnItems as $item): ?>
                                        <tr>
                                            <td><?= proc_safe($item['item_name'] ?? '-'); ?></td>
                                            <td class="num"><?= proc_safe(proc_grn_reg_qty($item['ordered_qty'] ?? 0)); ?></td>
                                            <td class="num"><?= proc_safe(proc_grn_reg_qty($item['received_qty'] ?? 0)); ?></td>
                                            <td><?= proc_safe($item['uom'] ?? 'Nos'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
