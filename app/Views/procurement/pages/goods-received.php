<?php include __DIR__ . '/_helpers.php'; ?>
<?php
use App\Models\Procurement\ProcurementGoodsReceivedModel;

$procUser = isset($procurement_user) && is_array($procurement_user) ? $procurement_user : array();
$hasInventory = !empty($has_inventory);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}
$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}

$grnModel = new ProcurementGoodsReceivedModel();
$screen = (!$hasInventory) ? $grnModel->screenData($procUser) : array(
    'available' => false,
    'awaiting' => array(),
    'grns' => array(),
    'summary' => array('awaiting' => 0, 'grns' => 0, 'emailed' => 0),
);
$awaiting = isset($screen['awaiting']) && is_array($screen['awaiting']) ? $screen['awaiting'] : array();
$grns = isset($screen['grns']) && is_array($screen['grns']) ? $screen['grns'] : array();
$summary = isset($screen['summary']) && is_array($screen['summary']) ? $screen['summary'] : array();

$site = function ($path = '') {
    return site_url($path);
};

if (!function_exists('proc_grn_money')) {
    function proc_grn_money($value)
    {
        return '₹' . number_format((float) $value, 2);
    }
}
?>
<style>
.grn-workspace{--grn-ink:#0f172a;--grn-muted:#64748b;--grn-line:#e2e8f0;--grn-card:#fff;--grn-accent:#0f766e;--grn-soft:#f0fdfa;padding:4px 2px 28px}
.grn-hero{display:flex;justify-content:space-between;gap:16px;align-items:flex-end;margin-bottom:18px}
.grn-eyebrow{display:block;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:var(--grn-muted);font-weight:700;margin-bottom:6px}
.grn-hero h2{margin:0;font-size:28px;line-height:1.15;color:var(--grn-ink)}
.grn-hero p{margin:8px 0 0;color:var(--grn-muted);max-width:62ch;line-height:1.55}
.grn-kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:18px}
.grn-kpi{background:var(--grn-card);border:1px solid var(--grn-line);border-radius:14px;padding:14px 16px}
.grn-kpi span{display:block;color:var(--grn-muted);font-size:12px;margin-bottom:6px}
.grn-kpi strong{font-size:22px;color:var(--grn-ink)}
.grn-grid{display:grid;grid-template-columns:1.1fr .9fr;gap:16px}
.grn-panel{background:var(--grn-card);border:1px solid var(--grn-line);border-radius:16px;overflow:hidden}
.grn-panel-head{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:16px 18px;border-bottom:1px solid var(--grn-line);background:linear-gradient(180deg,var(--grn-soft),#fff)}
.grn-panel-title{font-weight:700;color:var(--grn-ink)}
.grn-panel-subtitle{color:var(--grn-muted);font-size:12px;margin-top:4px}
.grn-chip{display:inline-flex;align-items:center;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:700;border:1px solid var(--grn-line);background:#fff;color:var(--grn-ink)}
.grn-chip.green{background:#ecfdf5;border-color:#a7f3d0;color:#047857}
.grn-chip.amber{background:#fffbeb;border-color:#fde68a;color:#b45309}
.grn-chip.red{background:#fef2f2;border-color:#fecaca;color:#b91c1c}
.grn-card{padding:16px 18px;border-bottom:1px solid var(--grn-line)}
.grn-card:last-child{border-bottom:0}
.grn-card-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.grn-card strong{display:block;color:var(--grn-ink);font-size:15px}
.grn-card small,.grn-card p{color:var(--grn-muted);font-size:12px;margin:4px 0 0;line-height:1.45}
.grn-meta{display:flex;flex-wrap:wrap;gap:10px 14px;margin-top:10px;color:var(--grn-muted);font-size:12px}
.grn-meta strong{display:inline;font-size:12px;color:var(--grn-ink)}
.grn-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
.grn-btn{border:1px solid var(--grn-line);background:#fff;color:var(--grn-ink);border-radius:10px;padding:8px 12px;font:inherit;font-weight:700;cursor:pointer}
.grn-btn.primary{background:var(--grn-accent);border-color:var(--grn-accent);color:#fff}
.grn-btn:disabled{opacity:.6;cursor:wait}
.grn-empty{padding:28px 18px;text-align:center;color:var(--grn-muted)}
.grn-empty strong{display:block;color:var(--grn-ink);margin-bottom:6px}
.grn-toast{position:fixed;right:18px;bottom:18px;z-index:10000;background:#0f172a;color:#fff;padding:12px 14px;border-radius:12px;max-width:360px;opacity:0;pointer-events:none;transition:.2s ease}
.grn-toast.show{opacity:1}
.grn-toast.error{background:#b91c1c}
.grn-toast.success{background:#047857}
.grn-blocked{padding:28px;border:1px dashed var(--grn-line);border-radius:16px;background:#fff;color:var(--grn-muted)}
.grn-lines{width:100%;border-collapse:collapse;margin-top:12px;font-size:12px}
.grn-lines th,.grn-lines td{padding:8px 6px;border-bottom:1px solid var(--grn-line);text-align:left}
.grn-lines th{color:var(--grn-muted);font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
.grn-lines input.grn-qty{width:88px;max-width:100%;padding:6px 8px;border:1px solid var(--grn-line);border-radius:8px;text-align:right;font:inherit;background:#fff}
.grn-lines th.num,.grn-lines td.num{text-align:right;font-variant-numeric:tabular-nums}
.grn-status{margin-top:10px;font-size:12px;color:var(--grn-muted)}
.grn-status.error{color:#b91c1c}
@media (max-width:980px){.grn-grid,.grn-kpis{grid-template-columns:1fr}.grn-hero{align-items:flex-start;flex-direction:column}}
</style>

<div class="grn-workspace" data-grn-page="goods-received">
    <?php if ($hasInventory): ?>
        <div class="grn-blocked">
            <strong style="display:block;color:#0f172a;margin-bottom:8px;">Inventory is connected</strong>
            Goods receipt stays in Inventory for this brand. Local Procurement GRN is for Pro+Finance and Procurement-only workspaces.
        </div>
    <?php else: ?>
        <div class="grn-hero">
            <div>
                <span class="grn-eyebrow">Goods Received</span>
                <h2>GRN</h2>
                <p>
                    After the vendor accepts the PO and goods arrive, create an internal GRN here.
                    It records received items/qty against the PO for returns (PRN) and is not emailed to the vendor.
                </p>
            </div>
            <button class="grn-btn" type="button" data-proc-go-page="grn-register">View GRN Register →</button>
        </div>

        <div class="grn-kpis">
            <div class="grn-kpi"><span>Awaiting GRN</span><strong><?= (int) ($summary['awaiting'] ?? 0); ?></strong></div>
            <div class="grn-kpi"><span>GRNs Stored</span><strong><?= (int) ($summary['grns'] ?? 0); ?></strong></div>
            <div class="grn-kpi"><span>Purpose</span><strong style="font-size:14px;">Internal note</strong></div>
        </div>

        <section class="grn-panel">
                <div class="grn-panel-head">
                    <div>
                        <div class="grn-panel-title">Ready for goods receipt</div>
                        <div class="grn-panel-subtitle">Vendor-accepted POs waiting for a GRN · all stored notes are in GRN Register</div>
                    </div>
                    <span class="grn-chip"><?= count($awaiting); ?> open</span>
                </div>

                <?php if (empty($awaiting)): ?>
                    <div class="grn-empty">
                        <strong>Nothing waiting</strong>
                        <span>Accepted POs without a GRN will appear here.</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($awaiting as $row): ?>
                        <?php
                        $poItems = isset($row['items']) && is_array($row['items']) ? $row['items'] : array();
                        $itemCount = (int) ($row['item_count'] ?? count($poItems));
                        $totalQty = (float) ($row['total_ordered_qty'] ?? 0);
                        ?>
                        <article class="grn-card" data-po-card="<?= (int) ($row['id'] ?? 0); ?>">
                            <div class="grn-card-top">
                                <div>
                                    <strong><?= proc_safe($row['po_no'] ?? '-'); ?></strong>
                                    <small><?= proc_safe($row['vendor_name'] ?? '-'); ?></small>
                                </div>
                                <div><strong><?= proc_grn_money($row['total_amount'] ?? 0); ?></strong></div>
                            </div>
                            <div class="grn-meta">
                                <span>Items: <strong><?= $itemCount; ?></strong></span>
                                <span>Ordered qty: <strong><?= proc_safe(rtrim(rtrim(number_format($totalQty, 3, '.', ''), '0'), '.')); ?></strong></span>
                                <?php if (!empty($row['invoice_no'])): ?>
                                    <span>Invoice: <strong><?= proc_safe($row['invoice_no']); ?></strong></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($poItems)): ?>
                                <table class="grn-lines">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th class="num">Ordered</th>
                                            <th class="num">Received</th>
                                            <th>UOM</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($poItems as $item): ?>
                                            <?php
                                            $orderedQty = (float) ($item['ordered_qty'] ?? 0);
                                            $orderedDisplay = rtrim(rtrim(number_format($orderedQty, 3, '.', ''), '0'), '.');
                                            if ($orderedDisplay === '') {
                                                $orderedDisplay = '0';
                                            }
                                            ?>
                                            <tr data-po-item-id="<?= (int) ($item['id'] ?? 0); ?>">
                                                <td><?= proc_safe($item['item_name'] ?? '-'); ?></td>
                                                <td class="num"><?= proc_safe($orderedDisplay); ?></td>
                                                <td class="num">
                                                    <input class="grn-qty" type="number" min="0" step="0.001"
                                                        max="<?= proc_safe($orderedQty); ?>"
                                                        value="<?= proc_safe($orderedDisplay); ?>"
                                                        data-ordered="<?= proc_safe($orderedQty); ?>"
                                                        aria-label="Received quantity for <?= proc_safe($item['item_name'] ?? 'item'); ?>">
                                                </td>
                                                <td><?= proc_safe($item['uom'] ?? 'Nos'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>
                            <div class="grn-actions">
                                <button class="grn-btn primary" type="button"
                                    data-po-id="<?= (int) ($row['id'] ?? 0); ?>"
                                    data-invoice-id="<?= (int) ($row['invoice_id'] ?? 0); ?>"
                                    data-invoice-no="<?= proc_safe($row['invoice_no'] ?? ''); ?>"
                                    onclick="procCreateGrnFromReady(this)">Create GRN</button>
                            </div>
                            <div class="grn-status" hidden></div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
    <?php endif; ?>
</div>

<script>
window.procGrnRoutes = {
    create: '<?= rtrim($site('procurement/goods-received/create'), '/'); ?>'
};

function procGrnAuthUrl(url){
    if (typeof window.procAuthUrl === 'function') {
        return window.procAuthUrl(url);
    }
    if (typeof window.procCurrentQueryString === 'function') {
        var qs = String(window.procCurrentQueryString() || '').replace(/^\?/, '');
        if (qs) {
            return url + (String(url).indexOf('?') >= 0 ? '&' : '?') + qs;
        }
    }
    if (window.location && window.location.search) {
        var q = String(window.location.search || '').replace(/^\?/, '');
        if (q) {
            url += (String(url).indexOf('?') >= 0 ? '&' : '?') + q;
        }
    }
    return url;
}

function procGrnAppendAuth(fd){
    if (!fd || typeof fd.append !== 'function') { return; }
    var auth = window.PROCUREMENT_AUTH_QUERY || {};
    var ctx = window.PROCUREMENT_COMPANY_CONTEXT || {};
    Object.keys(auth).forEach(function (key) {
        if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '' && !fd.has(key)) {
            fd.append(key, String(auth[key]));
        }
    });
    if (parseInt(ctx.brand_id || 0, 10) > 0 && !fd.has('brand_id')) {
        fd.append('brand_id', String(ctx.brand_id));
    }
}

function procGrnBusy(button, busyText){
    if(!button){ return function(){}; }
    var old = button.textContent;
    button.disabled = true;
    button.setAttribute('data-busy', '1');
    button.textContent = busyText || 'Working...';
    return function(){
        button.disabled = false;
        button.removeAttribute('data-busy');
        button.textContent = old;
    };
}

function procGrnShowStatus(status, message, isError){
    if (!status) { return; }
    status.hidden = false;
    status.className = isError ? 'grn-status error' : 'grn-status';
    status.textContent = message || '';
}

function procCreateGrnFromReady(button){
    if (!button || button.getAttribute('data-busy') === '1') { return; }
    var poId = parseInt(button.getAttribute('data-po-id') || '0', 10);
    if(!poId){ return; }
    var card = button.closest('[data-po-card]');
    var status = card ? card.querySelector('.grn-status') : null;
    if (status) {
        status.hidden = true;
        status.textContent = '';
        status.className = 'grn-status';
    }

    var fd = new FormData();
    fd.append('invoice_id', button.getAttribute('data-invoice-id') || '0');
    fd.append('invoice_no', button.getAttribute('data-invoice-no') || '');
    procGrnAppendAuth(fd);

    var lineIndex = 0;
    var totalReceived = 0;
    if (card) {
        var rows = card.querySelectorAll('tr[data-po-item-id]');
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var poItemId = parseInt(row.getAttribute('data-po-item-id') || '0', 10);
            var input = row.querySelector('input.grn-qty');
            if (!poItemId || !input) { continue; }
            var ordered = parseFloat(input.getAttribute('data-ordered') || '0');
            var received = parseFloat(input.value || '0');
            if (isNaN(received) || received < 0) { received = 0; }
            if (!isNaN(ordered) && ordered > 0 && received > ordered) {
                received = ordered;
                input.value = ordered;
            }
            fd.append('lines[' + lineIndex + '][po_item_id]', String(poItemId));
            fd.append('lines[' + lineIndex + '][received_qty]', String(received));
            totalReceived += received;
            lineIndex++;
        }
    }

    if (totalReceived <= 0) {
        procGrnShowStatus(status, 'Enter received quantity greater than zero for at least one item.', true);
        return;
    }

    var done = procGrnBusy(button, 'Creating...');
    fetch(procGrnAuthUrl(window.procGrnRoutes.create + '/' + poId), {
        method: 'POST',
        body: fd,
        headers: {'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json'},
        credentials: 'same-origin'
    }).then(function(r){
        return r.text().then(function(text){
            var res = null;
            if (text) {
                try {
                    res = JSON.parse(text);
                } catch (err) {
                    var cleaned = String(text).replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                    res = {
                        success: false,
                        message: cleaned
                            ? ('Unable to create GRN. Server said: ' + cleaned.substring(0, 180))
                            : ('Unable to create GRN (HTTP ' + r.status + ').')
                    };
                }
            }
            if (!res || typeof res !== 'object') {
                res = { success: false, message: 'Unable to create GRN (empty response, HTTP ' + r.status + ').' };
            }
            if (!r.ok && res.success) {
                res.success = false;
                res.message = res.message || ('Unable to create GRN (HTTP ' + r.status + ').');
            }
            return res;
        });
    }).then(function(res){
        if(res.success){
            if (typeof window.procurementLoadPage === 'function') {
                window.procurementLoadPage('grn-register');
                return;
            }
            var nav = document.querySelector('.proc-nav-item[data-page="grn-register"]');
            if (nav) { nav.click(); return; }
            window.location.reload();
            return;
        }
        procGrnShowStatus(status, res.message || 'Unable to create GRN.', true);
    }).catch(function(err){
        procGrnShowStatus(status, (err && err.message) ? err.message : 'Unable to create GRN.', true);
    }).finally(done);
}
</script>
