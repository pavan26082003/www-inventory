<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$incomingReturns = isset($incoming_return_requests) && is_array($incoming_return_requests) ? $incoming_return_requests : array();
$returns = isset($purchase_returns) && is_array($purchase_returns) ? $purchase_returns : array();

if (!function_exists('prn_safe')) {
    function prn_safe($value)
    {
        if (function_exists('proc_safe')) {
            return proc_safe($value);
        }

        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('prn_money')) {
    function prn_money($value)
    {
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('prn_label')) {
    function prn_label($value)
    {
        return ucwords(str_replace('_', ' ', (string) $value));
    }
}

$incomingCount = count($incomingReturns);
$openCount = 0;
$vendorPending = 0;
$sentBack = 0;

foreach ($returns as $r) {
    $status = strtolower((string)($r['return_status'] ?? ''));
    $vendor = strtolower((string)($r['vendor_accept_status'] ?? 'pending'));

    if (!in_array($status, array('closed', 'deleted'), true)) {
        $openCount++;
    }

    if ($status === 'sent_to_vendor' && $vendor === 'pending') {
        $vendorPending++;
    }

    if (!empty($r['inventory_update_erp_request_id'])) {
        $sentBack++;
    }
}

$csrfName = function_exists('csrf_token') ? csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
?>

<style>
    .prn-page {
        display: grid;
        gap: 14px;
    }

    .prn-hero {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 14px;
        align-items: end;
        border: 1px solid var(--line);
        border-radius: 22px;
        background: var(--card);
        padding: 18px;
        box-shadow: 0 14px 34px rgba(15, 23, 42, .06);
    }

    .prn-hero h2 {
        margin: 0;
        color: var(--text);
        font-size: 24px;
        font-weight: 950;
        letter-spacing: -.03em;
    }

    .prn-hero p {
        margin: 7px 0 0;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.55;
        font-weight: 650;
    }

    .prn-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(92px, 1fr));
        gap: 9px;
    }

    .prn-stat {
        border: 1px solid var(--line);
        border-radius: 15px;
        background: color-mix(in srgb, var(--bg) 45%, var(--card));
        padding: 11px;
    }

    .prn-stat span {
        display: block;
        color: var(--muted);
        font-size: 10px;
        font-weight: 950;
        text-transform: uppercase;
        letter-spacing: .06em;
    }

    .prn-stat strong {
        display: block;
        margin-top: 5px;
        color: var(--text);
        font-size: 20px;
        font-weight: 950;
    }

    .prn-panel {
        border: 1px solid var(--line);
        border-radius: 20px;
        background: var(--card);
        box-shadow: 0 14px 34px rgba(15, 23, 42, .05);
        overflow: hidden;
    }

    .prn-panel-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
        padding: 15px 16px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--bg) 35%, var(--card));
    }

    .prn-panel-head strong {
        display: block;
        color: var(--text);
        font-size: 15px;
        font-weight: 950;
    }

    .prn-panel-head span {
        display: block;
        margin-top: 4px;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.45;
        font-weight: 650;
    }

    .prn-tools {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .prn-filter {
        height: 38px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--card);
        color: var(--text);
        padding: 0 11px;
        font-size: 12.5px;
        font-weight: 700;
    }

    .prn-list {
        display: grid;
        gap: 10px;
        padding: 12px;
    }

    .prn-row {
        border: 1px solid var(--line);
        border-radius: 18px;
        background: color-mix(in srgb, var(--card) 96%, var(--bg));
        padding: 13px;
        display: grid;
        gap: 11px;
    }

    .prn-row-top {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: start;
    }

    .prn-row h3 {
        margin: 0;
        color: var(--text);
        font-size: 14.5px;
        font-weight: 950;
        line-height: 1.35;
    }

    .prn-row small {
        display: block;
        margin-top: 4px;
        color: var(--muted);
        font-size: 11.8px;
        line-height: 1.45;
        font-weight: 650;
    }

    .prn-badge {
        display: inline-flex;
        width: max-content;
        align-items: center;
        padding: 6px 9px;
        border-radius: 999px;
        background: color-mix(in srgb, var(--brand) 8%, var(--card));
        border: 1px solid color-mix(in srgb, var(--brand) 22%, var(--line));
        color: var(--brand);
        font-size: 11px;
        font-weight: 950;
        white-space: nowrap;
    }

    .prn-badge.ok {
        color: #15803d;
        background: color-mix(in srgb, #16a34a 9%, var(--card));
        border-color: color-mix(in srgb, #16a34a 24%, var(--line));
    }

    .prn-badge.bad {
        color: #b91c1c;
        background: color-mix(in srgb, #dc2626 8%, var(--card));
        border-color: color-mix(in srgb, #dc2626 20%, var(--line));
    }

    .prn-badge.warn {
        color: #b45309;
        background: color-mix(in srgb, #f59e0b 10%, var(--card));
        border-color: color-mix(in srgb, #f59e0b 25%, var(--line));
    }

    .prn-mini-items {
        display: flex;
        gap: 7px;
        flex-wrap: wrap;
    }

    .prn-chip {
        display: inline-flex;
        gap: 5px;
        align-items: center;
        padding: 6px 8px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: var(--card);
        color: var(--muted);
        font-size: 11.5px;
        font-weight: 750;
    }

    .prn-chip b {
        color: var(--text);
    }

    .prn-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 8px;
    }

    .prn-fact {
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--card);
        padding: 9px 10px;
    }

    .prn-fact span {
        display: block;
        color: var(--muted);
        font-size: 10px;
        font-weight: 950;
        text-transform: uppercase;
        letter-spacing: .06em;
    }

    .prn-fact strong {
        display: block;
        margin-top: 5px;
        color: var(--text);
        font-size: 12.5px;
        font-weight: 950;
        word-break: break-word;
    }

    .prn-actions {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
        flex-wrap: wrap;
    }

    .prn-btn {
        min-height: 34px;
        border: 1px solid color-mix(in srgb, var(--brand) 22%, var(--line));
        border-radius: 11px;
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        color: var(--brand);
        cursor: pointer;
        padding: 7px 11px;
        font-size: 11.8px;
        font-weight: 950;
    }

    .prn-btn.primary {
        background: var(--brand);
        border-color: var(--brand);
        color: #fff;
    }

    .prn-btn.danger {
        background: #dc2626;
        border-color: #dc2626;
        color: #fff;
    }

    .prn-btn:disabled {
        opacity: .62;
        cursor: not-allowed;
    }

    .prn-empty {
        margin: 12px;
        padding: 26px 18px;
        border: 1px dashed var(--line);
        border-radius: 16px;
        background: color-mix(in srgb, var(--bg) 55%, var(--card));
        text-align: center;
    }

    .prn-empty strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        font-weight: 950;
    }

    .prn-empty span {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        font-size: 12.5px;
    }

    .prn-hidden {
        display: none;
    }

    .prn-modal {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .56);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 18px;
    }

    .prn-modal.show {
        display: flex;
    }

    .prn-modal-card {
        width: min(940px, 100%);
        max-height: 88vh;
        overflow: auto;
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: 0 24px 80px rgba(0, 0, 0, .25);
    }

    .prn-modal-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: center;
        padding: 16px 18px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--bg) 35%, var(--card));
    }

    .prn-modal-head strong {
        font-size: 16px;
        font-weight: 950;
        color: var(--text);
    }

    .prn-modal-body {
        padding: 16px;
        display: grid;
        gap: 12px;
    }

    .prn-table-wrap {
        overflow: auto;
        border: 1px solid var(--line);
        border-radius: 14px;
    }

    .prn-table {
        width: 100%;
        min-width: 720px;
        border-collapse: collapse;
    }

    .prn-table th {
        padding: 10px;
        background: color-mix(in srgb, var(--bg) 50%, var(--card));
        border-bottom: 1px solid var(--line);
        color: var(--muted);
        font-size: 11px;
        font-weight: 950;
        text-align: left;
        text-transform: uppercase;
    }

    .prn-table td {
        padding: 10px;
        border-bottom: 1px solid var(--line);
        color: var(--text);
        font-size: 12.5px;
        vertical-align: top;
    }

    .prn-table tr:last-child td {
        border-bottom: 0;
    }

    .prn-textarea {
        width: 100%;
        min-height: 94px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--card);
        color: var(--text);
        padding: 10px;
        font-size: 13px;
        font-weight: 650;
        resize: vertical;
    }

    .prn-toast {
        position: fixed;
        right: 18px;
        top: 18px;
        z-index: 10000;
        max-width: 430px;
        border-radius: 14px;
        padding: 12px 14px;
        font-size: 13px;
        font-weight: 850;
        box-shadow: 0 14px 34px rgba(15, 23, 42, .18);
    }

    .prn-toast.success {
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
    }

    .prn-toast.error {
        background: #fee2e2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    @media(max-width:980px) {

        .prn-hero,
        .prn-panel-head,
        .prn-row-top {
            grid-template-columns: 1fr;
        }

        .prn-stats,
        .prn-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .prn-tools,
        .prn-actions {
            justify-content: flex-start;
        }
    }

    @media(max-width:560px) {

        .prn-stats,
        .prn-grid {
            grid-template-columns: 1fr;
        }

        .prn-btn,
        .prn-filter {
            width: 100%;
        }
    }
</style>

<div class="prn-page">
    <section class="prn-hero">
        <div>
            <h2>Purchase Return Notes</h2>
            <p>Inventory creates PRN and sends it to Procurement. Procurement reviews, sends it to vendor, records vendor response, then sends updated PRN back to Inventory.</p>
        </div>

        <div class="prn-stats">
            <div class="prn-stat">
                <span>Incoming</span>
                <strong><?= (int) $incomingCount; ?></strong>
            </div>

            <div class="prn-stat">
                <span>Open</span>
                <strong><?= (int) $openCount; ?></strong>
            </div>

            <div class="prn-stat">
                <span>Vendor Pending</span>
                <strong><?= (int) $vendorPending; ?></strong>
            </div>

            <div class="prn-stat">
                <span>Back to Inventory</span>
                <strong><?= (int) $sentBack; ?></strong>
            </div>
        </div>
    </section>

    <section class="prn-panel">
        <header class="prn-panel-head">
            <div>
                <strong>Incoming PRNs from Inventory</strong>
                <span>Click Review PRN to open details, then send to vendor or reject back to Inventory.</span>
            </div>

            <div class="prn-tools">
                <button class="prn-btn" type="button" data-prn-refresh>Refresh</button>
            </div>
        </header>

        <?php if (empty($incomingReturns)): ?>
            <div class="prn-empty">
                <strong>No incoming PRN from Inventory</strong>
                <span>Inventory must insert PRN into the common ERP request table with target_module = procurement.</span>
            </div>
        <?php else: ?>
            <div class="prn-list">
                <?php foreach ($incomingReturns as $req): ?>
                    <?php
                    $reqId = (int)($req['id'] ?? 0);
                    $items = isset($req['items']) && is_array($req['items']) ? $req['items'] : array();
                    $isReplacement = strtolower((string)($req['return_type'] ?? 'return_credit')) === 'replacement';
                    $already = !empty($req['already_reviewed']);
                    $localReturnId = (int)($req['local_return_id'] ?? 0);

                    $payloadForJs = array(
                        'erp_request_id' => $reqId,
                        'local_return_id' => $localReturnId,
                        'already_reviewed' => $already ? 1 : 0,
                        'prn_no' => $req['prn_no'] ?? ($req['request_no'] ?? 'PRN'),
                        'po_no' => $req['po_no'] ?? '',
                        'vendor_id' => $req['vendor_id'] ?? '',
                        'vendor_name' => $req['vendor_name'] ?? '',
                        'vendor_email' => $req['vendor_email'] ?? '',
                        'return_type' => $req['return_type'] ?? 'return_credit',
                        'reason' => $req['return_reason'] ?? '',
                        'items' => $items
                    );
                    ?>
                    <article class="prn-row"
                        data-incoming-prn-card
                        data-erp-id="<?= (int) $reqId; ?>"
                        data-local-return-id="<?= (int) $localReturnId; ?>"
                        data-prn-json="<?= prn_safe(rawurlencode(json_encode($payloadForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))); ?>">
                        <div class="prn-row-top">
                            <div>
                                <h3><?= prn_safe($req['prn_no'] ?? ($req['request_no'] ?? 'PRN')); ?> · <?= prn_safe($req['request_title'] ?? 'Inventory PRN'); ?></h3>
                                <small>
                                    PO: <?= prn_safe(($req['po_no'] ?? '') !== '' ? $req['po_no'] : '-'); ?>
                                    · Vendor: <?= prn_safe(($req['vendor_name'] ?? '') !== '' ? $req['vendor_name'] : '-'); ?>
                                    · Email: <?= prn_safe(($req['vendor_email'] ?? '') !== '' ? $req['vendor_email'] : '-'); ?>
                                    · Reason: <?= prn_safe($req['return_reason'] ?? '-'); ?>
                                </small>
                            </div>

                            <span class="prn-badge <?= $isReplacement ? 'warn' : ''; ?>">
                                <?= $isReplacement ? 'Replacement' : 'Return / Refund'; ?>
                            </span>
                        </div>

                        <div class="prn-mini-items">
                            <?php foreach (array_slice($items, 0, 6) as $it): ?>
                                <span class="prn-chip">
                                    <?= prn_safe($it['item_name'] ?? 'Item'); ?>
                                    <b><?= prn_safe($it['return_qty'] ?? 0); ?> <?= prn_safe($it['uom'] ?? ''); ?></b>
                                </span>
                            <?php endforeach; ?>

                            <?php if (count($items) > 6): ?>
                                <span class="prn-chip">+<?= count($items) - 6; ?> more</span>
                            <?php endif; ?>
                        </div>

                        <div class="prn-actions">
                            <?php if ($already): ?>
                                <button class="prn-btn" type="button" data-prn-open-existing="<?= (int) $localReturnId; ?>">Open Reviewed PRN</button>
                                <span class="prn-badge ok">Under Procurement Queue</span>
                            <?php else: ?>
                                <button class="prn-btn primary" type="button" data-prn-review-open>Review PRN</button>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="prn-panel">
        <header class="prn-panel-head">
            <div>
                <strong>Procurement PRN Queue</strong>
                <span>Send PRN to vendor, then update the same ERP request row so Inventory can pull the final PRN status.</span>
            </div>

            <div class="prn-tools">
                <select class="prn-filter" id="prnTypeFilter">
                    <option value="">All types</option>
                    <option value="return_credit">Return / Refund</option>
                    <option value="replacement">Replacement</option>
                </select>

                <input class="prn-filter" id="prnSearch" placeholder="Search PRN, vendor, product">
            </div>
        </header>

        <?php if (empty($returns)): ?>
            <div class="prn-empty">
                <strong>No PRN in Procurement queue</strong>
                <span>Review an incoming Inventory PRN to start vendor communication.</span>
            </div>
        <?php else: ?>
            <div class="prn-list">
                <?php foreach ($returns as $r): ?>
                    <?php
                    $returnId = (int)($r['id'] ?? 0);
                    $poNo = isset($r['po_no']) && trim((string)$r['po_no']) !== '' ? $r['po_no'] : '-';
                    $vendorName = isset($r['vendor_name']) && trim((string)$r['vendor_name']) !== '' ? $r['vendor_name'] : '-';
                    $vendorEmail = isset($r['vendor_email']) && trim((string)$r['vendor_email']) !== '' ? $r['vendor_email'] : '-';
                    $items = isset($r['items']) && is_array($r['items']) ? $r['items'] : array();
                    $rtype = strtolower((string)($r['return_type'] ?? 'return_credit'));
                    $isReplacement = $rtype === 'replacement';
                    $status = strtolower((string)($r['return_status'] ?? 'under_procurement_review'));
                    $vendorStatus = strtolower((string)($r['vendor_accept_status'] ?? 'pending'));
                    $inventorySent = !empty($r['inventory_update_erp_request_id']) || $status === 'sent_back_to_inventory' || strtolower((string)($r['inventory_status'] ?? '')) === 'sent_back_to_inventory';
                    $search = strtolower(($r['return_no'] ?? '') . ' ' . ($r['po_no'] ?? '') . ' ' . ($r['vendor_name'] ?? '') . ' ' . $rtype . ' ' . $status . ' ' . json_encode($items));
                    ?>
                    <article class="prn-row" data-prn-row data-type="<?= prn_safe($rtype); ?>" data-search="<?= prn_safe($search); ?>">
                        <div class="prn-row-top">
                            <div>
                                <h3><?= prn_safe($r['return_no'] ?? 'PRN'); ?> · <?= $isReplacement ? 'Replacement' : 'Return / Refund'; ?></h3>
                                <small>
                                    Vendor: <?= prn_safe($vendorName); ?>
                                    · Email: <?= prn_safe($vendorEmail); ?>
                                    · PO: <?= prn_safe($poNo); ?>
                                    · <?= prn_safe($r['return_reason'] ?? ''); ?>
                                </small>
                            </div>

                            <span class="prn-badge <?= $vendorStatus === 'accepted' ? 'ok' : ($vendorStatus === 'rejected' ? 'bad' : 'warn'); ?>">
                                <?= prn_safe(prn_label($vendorStatus)); ?>
                            </span>
                        </div>

                        <div class="prn-grid">
                            <div class="prn-fact">
                                <span>Type</span>
                                <strong><?= $isReplacement ? 'Replacement' : 'Return / Refund'; ?></strong>
                            </div>

                            <div class="prn-fact">
                                <span>Products</span>
                                <strong><?= count($items); ?> item(s)</strong>
                            </div>

                            <div class="prn-fact">
                                <span>Return Value</span>
                                <strong><?= prn_money($r['return_value'] ?? 0); ?></strong>
                            </div>

                            <div class="prn-fact">
                                <span>Status</span>
                                <strong><?= prn_safe(prn_label($status)); ?></strong>
                            </div>

                            <div class="prn-fact">
                                <span>Inventory</span>
                                <strong><?= $inventorySent ? 'Sent Back' : 'Pending'; ?></strong>
                            </div>
                        </div>

                        <div class="prn-mini-items">
                            <?php foreach (array_slice($items, 0, 5) as $it): ?>
                                <span class="prn-chip">
                                    <?= prn_safe($it['item_name'] ?? 'Item'); ?>
                                    <b><?= prn_safe($it['return_qty'] ?? 0); ?> <?= prn_safe($it['uom'] ?? ''); ?></b>
                                </span>
                            <?php endforeach; ?>
                        </div>

                        <div class="prn-hidden" id="prnDetail<?= (int) $returnId; ?>">
                            <div class="prn-grid">
                                <div class="prn-fact">
                                    <span>PRN No</span>
                                    <strong><?= prn_safe($r['return_no'] ?? '-'); ?></strong>
                                </div>

                                <div class="prn-fact">
                                    <span>PO No</span>
                                    <strong><?= prn_safe($poNo); ?></strong>
                                </div>

                                <div class="prn-fact">
                                    <span>Vendor</span>
                                    <strong><?= prn_safe($vendorName); ?></strong>
                                </div>

                                <div class="prn-fact">
                                    <span>Vendor Email</span>
                                    <strong><?= prn_safe($vendorEmail); ?></strong>
                                </div>

                                <div class="prn-fact">
                                    <span>Value</span>
                                    <strong><?= prn_money($r['return_value'] ?? 0); ?></strong>
                                </div>
                            </div>

                            <div class="prn-table-wrap">
                                <table class="prn-table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Return Qty</th>
                                            <th>Replacement Qty</th>
                                            <th>UOM</th>
                                            <th>Value</th>
                                            <th>Reason</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach ($items as $it): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= prn_safe($it['item_name'] ?? 'Item'); ?></strong><br>
                                                    <small><?= prn_safe($it['item_code'] ?? ''); ?></small>
                                                </td>

                                                <td><?= prn_safe($it['return_qty'] ?? 0); ?></td>
                                                <td><?= prn_safe($it['replacement_qty'] ?? 0); ?></td>
                                                <td><?= prn_safe($it['uom'] ?? ''); ?></td>
                                                <td><?= prn_money($it['line_value'] ?? 0); ?></td>
                                                <td><?= prn_safe($it['return_reason'] ?? '-'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php if (!empty($r['vendor_accept_url']) || !empty($r['vendor_reject_url'])): ?>
                                <div class="prn-fact">
                                    <span>Vendor Response Links</span>
                                    <strong>
                                        <?php if (!empty($r['vendor_accept_url'])): ?>
                                            Accept: <?= prn_safe($r['vendor_accept_url']); ?><br>
                                        <?php endif; ?>

                                        <?php if (!empty($r['vendor_reject_url'])): ?>
                                            Reject: <?= prn_safe($r['vendor_reject_url']); ?>
                                        <?php endif; ?>
                                    </strong>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="prn-actions">
                            <button class="prn-btn" type="button" data-prn-view="<?= (int) $returnId; ?>">View Details</button>

                            <?php if ($status === 'under_procurement_review'): ?>
                                <button class="prn-btn primary" type="button" data-prn-send-vendor="<?= (int) $returnId; ?>">Send PRN to Vendor</button>
                            <?php endif; ?>

                            <?php if ($vendorStatus !== 'pending' && !$inventorySent): ?>
                                <button class="prn-btn primary" type="button" data-prn-send-inventory="<?= (int) $returnId; ?>">Update PRN Status to Inventory</button>
                            <?php endif; ?>

                            <?php if ($inventorySent): ?>
                                <button class="prn-btn" type="button" data-prn-close="<?= (int) $returnId; ?>">Close PRN</button>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="prn-modal" id="prnModal">
    <div class="prn-modal-card">
        <div class="prn-modal-head">
            <strong id="prnModalTitle">PRN Details</strong>
            <button class="prn-btn" type="button" id="prnModalClose">Close</button>
        </div>

        <div class="prn-modal-body" id="prnModalBody"></div>
    </div>
</div>

<script>
    (function() {
        var ENDPOINTS = {
            review: '<?= site_url('procurement/returns/review-prn'); ?>',
            reject: '<?= site_url('procurement/returns/reject-prn'); ?>',
            sendVendor: '<?= site_url('procurement/returns/send-vendor'); ?>',
            sendInventory: '<?= site_url('procurement/returns/send-inventory'); ?>',
            close: '<?= site_url('procurement/returns/close'); ?>'
        };

        var CSRF_NAME = <?= json_encode($csrfName); ?>;
        var CSRF_HASH = <?= json_encode($csrfHash); ?>;

        function qs(selector, root) {
            return (root || document).querySelector(selector);
        }

        function qsa(selector, root) {
            return Array.prototype.slice.call((root || document).querySelectorAll(selector));
        }

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, function(c) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                } [c];
            });
        }

        function showToast(type, text) {
            var old = qs('#prnToast');

            if (old) {
                old.remove();
            }

            var box = document.createElement('div');
            box.id = 'prnToast';
            box.className = 'prn-toast ' + (type === 'success' ? 'success' : 'error');
            box.innerHTML = escapeHtml(text || '');
            document.body.appendChild(box);

            setTimeout(function() {
                if (box && box.parentNode) {
                    box.parentNode.removeChild(box);
                }
            }, 4200);
        }

        function setBusy(button, busy, text) {
            if (!button) {
                return;
            }

            if (busy) {
                button.dataset.oldText = button.innerHTML;
                button.disabled = true;
                button.innerHTML = text || 'Processing...';
                return;
            }

            button.disabled = false;
            button.innerHTML = button.dataset.oldText || button.innerHTML;
            delete button.dataset.oldText;
        }

        function post(url, data) {
            var fd = new FormData();

            Object.keys(data || {}).forEach(function(key) {
                fd.append(key, data[key]);
            });

            if (CSRF_NAME && CSRF_HASH) {
                fd.append(CSRF_NAME, CSRF_HASH);
            }

            return fetch(url, {
                method: 'POST',
                body: fd,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function(response) {
                return response.text().then(function(text) {
                    var json;

                    try {
                        json = JSON.parse(text);
                    } catch (e) {
                        throw new Error(text ? text.substring(0, 320) : 'Server returned empty response.');
                    }

                    if (!response.ok) {
                        throw new Error(json.message || ('HTTP ' + response.status));
                    }

                    return json;
                });
            });
        }

        function reloadPage() {
            if (typeof window.procRefreshCurrentPage === 'function') {
                window.procRefreshCurrentPage();
            } else if (window.procurementLoadPage) {
                window.procurementLoadPage('purchase-returns');
            }
        }

        function openModal(title, bodyHtml) {
            var modal = qs('#prnModal');
            var body = qs('#prnModalBody');
            var titleBox = qs('#prnModalTitle');

            if (!modal || !body || !titleBox) {
                return;
            }

            titleBox.innerHTML = escapeHtml(title || 'PRN Details');
            body.innerHTML = bodyHtml || '';
            modal.classList.add('show');
        }

        function closeModal() {
            var modal = qs('#prnModal');

            if (modal) {
                modal.classList.remove('show');
            }
        }

        function parseIncomingPayload(card) {
            var encoded = card ? card.getAttribute('data-prn-json') : '';

            try {
                return JSON.parse(decodeURIComponent(encoded || ''));
            } catch (e) {
                return {};
            }
        }

        function itemRows(items) {
            var rows = '';

            (items || []).forEach(function(item) {
                rows += '' +
                    '<tr>' +
                    '<td><strong>' + escapeHtml(item.item_name || 'Item') + '</strong><br><small>' + escapeHtml(item.item_code || '') + '</small></td>' +
                    '<td>' + escapeHtml(item.received_qty || '0') + '</td>' +
                    '<td>' + escapeHtml(item.return_qty || '0') + '</td>' +
                    '<td>' + escapeHtml(item.replacement_qty || '0') + '</td>' +
                    '<td>' + escapeHtml(item.uom || '') + '</td>' +
                    '<td>' + escapeHtml(item.return_reason || item.reason || '') + '</td>' +
                    '</tr>';
            });

            if (!rows) {
                rows = '<tr><td colspan="6">No item details found.</td></tr>';
            }

            return rows;
        }

        function openIncomingReview(card) {
            var payload = parseIncomingPayload(card);
            var erpId = String(payload.erp_request_id || card.getAttribute('data-erp-id') || '');
            var type = String(payload.return_type || 'return_credit');
            var typeLabel = type === 'replacement' ? 'Replacement' : 'Return / Refund';

            var html = '' +
                '<div class="prn-grid">' +
                '<div class="prn-fact"><span>PRN No</span><strong>' + escapeHtml(payload.prn_no || 'PRN') + '</strong></div>' +
                '<div class="prn-fact"><span>PO No</span><strong>' + escapeHtml(payload.po_no || '-') + '</strong></div>' +
                '<div class="prn-fact"><span>Vendor</span><strong>' + escapeHtml(payload.vendor_name || '-') + '</strong></div>' +
                '<div class="prn-fact"><span>Vendor Email</span><strong>' + escapeHtml(payload.vendor_email || '-') + '</strong></div>' +
                '<div class="prn-fact"><span>Type</span><strong>' + escapeHtml(typeLabel) + '</strong></div>' +
                '</div>' +

                '<div class="prn-fact">' +
                '<span>Reason</span>' +
                '<strong>' + escapeHtml(payload.reason || '-') + '</strong>' +
                '</div>' +

                '<div class="prn-table-wrap">' +
                '<table class="prn-table">' +
                '<thead>' +
                '<tr>' +
                '<th>Product</th>' +
                '<th>Received Qty</th>' +
                '<th>Return Qty</th>' +
                '<th>Replacement Qty</th>' +
                '<th>UOM</th>' +
                '<th>Reason</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>' + itemRows(payload.items || []) + '</tbody>' +
                '</table>' +
                '</div>' +

                '<div id="prnRejectBox" style="display:none;">' +
                '<div class="prn-fact">' +
                '<span>Reject Reason</span>' +
                '<strong><textarea class="prn-textarea" id="prnRejectNote" placeholder="Enter reason for rejecting this Inventory PRN"></textarea></strong>' +
                '</div>' +
                '</div>' +

                '<div class="prn-actions" style="justify-content:flex-end;">' +
                '<button class="prn-btn danger" type="button" data-modal-show-reject>Reject PRN</button>' +
                '<button class="prn-btn danger" type="button" data-modal-confirm-reject="' + escapeHtml(erpId) + '" style="display:none;">Confirm Reject</button>' +
                '<button class="prn-btn primary" type="button" data-modal-submit-vendor="' + escapeHtml(erpId) + '">Submit & Send to Vendor</button>' +
                '</div>';

            openModal('Review Inventory PRN', html);
        }

        function filterRows() {
            var type = String((qs('#prnTypeFilter') || {}).value || '');
            var query = String((qs('#prnSearch') || {}).value || '').toLowerCase().trim();

            qsa('[data-prn-row]').forEach(function(row) {
                var rowType = String(row.getAttribute('data-type') || '');
                var search = String(row.getAttribute('data-search') || '').toLowerCase();

                row.style.display = (!type || rowType === type) && (!query || search.indexOf(query) !== -1) ? '' : 'none';
            });
        }

        document.addEventListener('click', function(event) {
            var btn;
            var card;
            var id;

            btn = event.target.closest('[data-prn-refresh]');
            if (btn) {
                event.preventDefault();
                reloadPage();
                return;
            }

            btn = event.target.closest('[data-prn-review-open]');
            if (btn) {
                event.preventDefault();
                card = event.target.closest('[data-incoming-prn-card]');

                if (card) {
                    openIncomingReview(card);
                }

                return;
            }

            btn = event.target.closest('[data-modal-submit-vendor]');
            if (btn) {
                event.preventDefault();

                id = btn.getAttribute('data-modal-submit-vendor');
                setBusy(btn, true, 'Sending...');

                post(ENDPOINTS.review + '/' + encodeURIComponent(id), {})
                    .then(function(json) {
                        if (!json.success) {
                            throw new Error(json.message || 'Unable to review PRN.');
                        }

                        var returnId = json.data && json.data.return_id ? json.data.return_id : 0;

                        if (!returnId) {
                            throw new Error('PRN reviewed, but return ID is missing.');
                        }

                        return post(ENDPOINTS.sendVendor + '/' + encodeURIComponent(returnId), {});
                    })
                    .then(function(json) {
                        if (!json.success) {
                            throw new Error(json.message || 'Unable to send PRN to vendor.');
                        }

                        showToast('success', json.message || 'PRN sent to vendor.');
                        closeModal();
                        setTimeout(reloadPage, 800);
                    })
                    .catch(function(error) {
                        showToast('error', error.message || 'Request failed.');
                        setBusy(btn, false);
                    });

                return;
            }

            btn = event.target.closest('[data-modal-show-reject]');
            if (btn) {
                event.preventDefault();

                var rejectBox = qs('#prnRejectBox');
                var confirmBtn = qs('[data-modal-confirm-reject]');

                if (rejectBox) {
                    rejectBox.style.display = '';
                }

                if (confirmBtn) {
                    confirmBtn.style.display = '';
                }

                btn.style.display = 'none';

                return;
            }

            btn = event.target.closest('[data-modal-confirm-reject]');
            if (btn) {
                event.preventDefault();

                id = btn.getAttribute('data-modal-confirm-reject');

                var noteBox = qs('#prnRejectNote');
                var note = noteBox ? String(noteBox.value || '').trim() : '';

                if (!note) {
                    showToast('error', 'Reject reason is required.');

                    if (noteBox) {
                        noteBox.focus();
                    }

                    return;
                }

                setBusy(btn, true, 'Rejecting...');

                post(ENDPOINTS.reject + '/' + encodeURIComponent(id), {
                        note: note
                    })
                    .then(function(json) {
                        if (!json.success) {
                            throw new Error(json.message || 'Unable to reject PRN.');
                        }

                        showToast('success', json.message || 'PRN rejected.');
                        closeModal();
                        setTimeout(reloadPage, 800);
                    })
                    .catch(function(error) {
                        showToast('error', error.message || 'Request failed.');
                        setBusy(btn, false);
                    });

                return;
            }

            btn = event.target.closest('[data-prn-open-existing]');
            if (btn) {
                event.preventDefault();

                var detailExisting = qs('#prnDetail' + btn.getAttribute('data-prn-open-existing'));

                if (detailExisting) {
                    openModal('Reviewed PRN Details', detailExisting.innerHTML);
                } else {
                    showToast('error', 'Reviewed PRN details are available in the Procurement PRN Queue below.');
                }

                return;
            }

            btn = event.target.closest('[data-prn-view]');
            if (btn) {
                event.preventDefault();

                var detailBox = qs('#prnDetail' + btn.getAttribute('data-prn-view'));

                if (detailBox) {
                    openModal('PRN Details', detailBox.innerHTML);
                }

                return;
            }

            btn = event.target.closest('[data-prn-send-vendor]');
            if (btn) {
                event.preventDefault();
                setBusy(btn, true, 'Sending...');

                post(ENDPOINTS.sendVendor + '/' + encodeURIComponent(btn.getAttribute('data-prn-send-vendor')), {})
                    .then(function(json) {
                        if (!json.success) {
                            throw new Error(json.message || 'Unable to send PRN to vendor.');
                        }

                        showToast('success', json.message || 'PRN sent to vendor.');
                        setTimeout(reloadPage, 800);
                    })
                    .catch(function(error) {
                        showToast('error', error.message || 'Request failed.');
                        setBusy(btn, false);
                    });

                return;
            }

            btn = event.target.closest('[data-prn-send-inventory]');
            if (btn) {
                event.preventDefault();
                setBusy(btn, true, 'Sending...');

                post(ENDPOINTS.sendInventory + '/' + encodeURIComponent(btn.getAttribute('data-prn-send-inventory')), {})
                    .then(function(json) {
                        if (!json.success) {
                            throw new Error(json.message || 'Unable to update PRN status for Inventory.');
                        }

                        showToast('success', json.message || 'PRN status updated for Inventory.');
                        setTimeout(reloadPage, 800);
                    })
                    .catch(function(error) {
                        showToast('error', error.message || 'Request failed.');
                        setBusy(btn, false);
                    });

                return;
            }

            btn = event.target.closest('[data-prn-close]');
            if (btn) {
                event.preventDefault();
                setBusy(btn, true, 'Closing...');

                post(ENDPOINTS.close + '/' + encodeURIComponent(btn.getAttribute('data-prn-close')), {
                        note: 'Closed from Procurement PRN page.'
                    })
                    .then(function(json) {
                        if (!json.success) {
                            throw new Error(json.message || 'Unable to close PRN.');
                        }

                        showToast('success', json.message || 'PRN closed.');
                        setTimeout(reloadPage, 800);
                    })
                    .catch(function(error) {
                        showToast('error', error.message || 'Request failed.');
                        setBusy(btn, false);
                    });

                return;
            }

            if (event.target.closest('#prnModalClose')) {
                event.preventDefault();
                closeModal();
            }
        });

        document.addEventListener('input', function(event) {
            if (event.target && event.target.id === 'prnSearch') {
                filterRows();
            }
        });

        document.addEventListener('change', function(event) {
            if (event.target && event.target.id === 'prnTypeFilter') {
                filterRows();
            }
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    }());
</script>