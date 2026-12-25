<?php include __DIR__ . '/_helpers.php'; ?>
<?php
$vendors = isset($vendors) && is_array($vendors) ? $vendors : array();
if (!function_exists('va_safe')) {
    function va_safe($v)
    {
        return function_exists('proc_safe') ? proc_safe($v) : htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }
}
?>
<style>
.va-page,.va-page *,.va-toast,.va-toast *,.va-viewer,.va-viewer *{box-sizing:border-box}
.va-page{
--c:var(--card,#fff);--bg:var(--bg,#f6f8fb);--t:var(--text,#0f172a);--m:var(--muted,#64748b);
--l:var(--line,#e2e8f0);--b:var(--brand,#25346f);--g:var(--green,#16a34a);--a:var(--amber,#d97706);--r:var(--red,#dc2626);
--soft:color-mix(in srgb,var(--c) 92%,var(--bg));--r6:6px;--r8:8px;
width:100%;max-width:1480px;margin:0 auto;display:grid;gap:14px;color:var(--t)
}
.va-hero{padding:18px 20px;border:1px solid var(--l);border-radius:var(--r8);background:linear-gradient(135deg,color-mix(in srgb,var(--b) 8%,var(--c)),var(--c) 55%)}
.va-hero h2{margin:0 0 6px;font-size:22px;font-weight:650;letter-spacing:-.02em}
.va-hero p{margin:0;color:var(--m);font-size:13px;line-height:1.55;max-width:980px}
.va-flow{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}
.va-flow span{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:5px;border:1px solid var(--l);background:var(--c);font-size:11px;font-weight:600;color:var(--m)}
.va-flow span em{font-style:normal;color:var(--b);font-weight:700}
.va-layout{display:grid;grid-template-columns:minmax(300px,.85fr) minmax(0,1.55fr);gap:14px;min-height:620px}
.va-side,.va-main{border:1px solid var(--l);border-radius:var(--r8);background:var(--c);overflow:hidden;display:flex;flex-direction:column;min-height:620px}
.va-side-head,.va-main-head{padding:14px 16px;border-bottom:1px solid var(--l);background:var(--soft)}
.va-side-head strong,.va-main-head strong{display:block;font-size:14px}
.va-side-head span,.va-main-head span{display:block;margin-top:3px;color:var(--m);font-size:12px}
.va-search-wrap{padding:12px 14px;border-bottom:1px solid var(--l);display:grid;gap:8px}
.va-search{width:100%;border:1px solid var(--l);border-radius:var(--r6);background:var(--c);color:var(--t);padding:10px 12px;font:inherit;font-size:13px}
.va-search:focus{outline:2px solid color-mix(in srgb,var(--b) 35%,transparent);border-color:color-mix(in srgb,var(--b) 40%,var(--l))}
.va-hint{font-size:11px;color:var(--m)}
.va-list{overflow:auto;flex:1;max-height:560px}
.va-item{display:grid;gap:4px;width:100%;text-align:left;border:0;border-bottom:1px solid var(--l);background:transparent;padding:12px 14px;cursor:pointer;color:var(--t);font:inherit}
.va-item:hover{background:var(--soft)}
.va-item.is-active{background:color-mix(in srgb,var(--b) 9%,var(--c));box-shadow:inset 3px 0 0 var(--b)}
.va-item .va-name{font-size:13px;font-weight:650}
.va-item .va-meta{font-size:11px;color:var(--m);line-height:1.45;font-family:ui-monospace,Consolas,monospace}
.va-item .va-chips{display:flex;flex-wrap:wrap;gap:5px;margin-top:4px}
.va-chip{display:inline-flex;padding:2px 7px;border-radius:4px;border:1px solid var(--l);background:var(--soft);font-size:10px;font-weight:700;color:var(--m)}
.va-detail{padding:16px;overflow:auto;flex:1;max-height:640px}
.va-empty{padding:48px 20px;text-align:center;color:var(--m)}
.va-empty strong{display:block;color:var(--t);margin-bottom:6px;font-size:15px}
.va-profile{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid var(--l)}
.va-profile h3{margin:0;font-size:18px;letter-spacing:-.01em}
.va-profile p{margin:4px 0 0;color:var(--m);font-size:12px;line-height:1.45}
.va-idrow{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.va-idpill{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:5px;border:1px solid var(--l);background:var(--soft);font-size:11px}
.va-idpill b{font-family:ui-monospace,Consolas,monospace;font-weight:700;color:var(--b)}
.va-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:0 0 14px}
.va-kpi{border:1px solid var(--l);border-radius:var(--r6);padding:10px 11px;background:var(--soft)}
.va-kpi span{display:block;font-size:10px;letter-spacing:.05em;text-transform:uppercase;color:var(--m);font-weight:700}
.va-kpi strong{display:block;margin-top:4px;font-size:17px}
.va-tabs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 14px}
.va-tab{border:1px solid var(--l);border-radius:var(--r6);background:var(--c);color:var(--t);padding:7px 11px;font:inherit;font-size:12px;font-weight:600;cursor:pointer}
.va-tab.active{background:var(--b);border-color:var(--b);color:#fff}
.va-section{display:none}.va-section.active{display:block}
.va-table{width:100%;border-collapse:collapse;font-size:13px;margin:0 0 8px}
.va-table th,.va-table td{padding:9px 10px;border-bottom:1px solid var(--l);text-align:left;vertical-align:top}
.va-table th{font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--m);background:var(--soft)}
.va-docgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:10px}
.va-doc{border:1px solid var(--l);border-radius:var(--r6);padding:12px;background:var(--soft);display:grid;gap:8px}
.va-doc h4{margin:0;font-size:13px;line-height:1.35}
.va-doc p{margin:0;font-size:11px;color:var(--m);line-height:1.4}
.va-doc-actions{display:flex;gap:6px;flex-wrap:wrap}
.va-btn{border:1px solid var(--l);border-radius:var(--r6);background:var(--c);color:var(--t);padding:7px 11px;font:inherit;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;white-space:nowrap}
.va-btn.primary{background:var(--b);border-color:var(--b);color:#fff}
.va-row-actions{display:inline-flex;flex-wrap:nowrap;gap:6px;align-items:center;justify-content:flex-end}
.va-table td.va-actions{width:148px;white-space:nowrap;vertical-align:middle;text-align:right}
.va-row-actions .va-btn{padding:5px 9px;font-size:11px;line-height:1.2;min-height:28px}
.va-badge{display:inline-flex;padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700;border:1px solid var(--l);background:var(--c);color:var(--m);text-transform:uppercase;letter-spacing:.04em}
.va-card{border:1px solid var(--l);border-radius:var(--r6);padding:12px;background:var(--soft);margin:0 0 10px}
.va-card h4{margin:0 0 6px;font-size:13px}
.va-card p{margin:0;color:var(--m);font-size:12px;line-height:1.45}
.va-viewer{position:fixed;inset:0;z-index:12000;display:none;place-items:center;background:color-mix(in srgb,var(--t) 48%,transparent);padding:18px}
.va-viewer.is-open{display:grid}
.va-viewer-card{width:min(980px,100%);height:min(88vh,900px);background:var(--c);border:1px solid var(--l);border-radius:var(--r8);overflow:hidden;display:flex;flex-direction:column}
.va-viewer-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;border-bottom:1px solid var(--l);background:var(--soft)}
.va-viewer-body{flex:1;background:#0b1220}
.va-viewer-body iframe{width:100%;height:100%;border:0;background:#fff}
@media(max-width:980px){
.va-layout,.va-kpis{grid-template-columns:1fr}
.va-side{min-height:auto;max-height:none}
.va-list{max-height:240px}
}
</style>

<div class="va-page">
    <section class="va-hero">
        <h2>Vendor Activities</h2>
        <p>Search by vendor code or ecosystem ID, then review purchase history, returns, and replacements. Use View or Print beside each PO, invoice, or PRN row.</p>
        <div class="va-flow">
            <span><em>1</em> Inventory PR + GRN</span>
            <span><em>2</em> Generate PRN · tag PO / invoice</span>
            <span><em>3</em> Send to vendor</span>
            <span><em>4</em> Vendor accept (+ docs / optional CN)</span>
            <span><em>5a</em> Replacement → inventory</span>
            <span><em>5b</em> Return → inventory (± finance)</span>
        </div>
    </section>

    <div class="va-layout">
        <aside class="va-side">
            <div class="va-side-head">
                <strong>Find vendor</strong>
                <span id="vaListMeta">Loading activity…</span>
            </div>
            <div class="va-search-wrap">
                <input class="va-search" id="vaSearch" type="search" placeholder="Vendor code or ecosystem ID" autocomplete="off">
                <div class="va-hint">Also matches vendor name. Example: VND-001 or ECO-…</div>
            </div>
            <div class="va-list" id="vaList"></div>
        </aside>
        <section class="va-main">
            <div class="va-main-head">
                <strong>Activity dossier</strong>
                <span>Purchase orders · invoices · returns · replacements · credit notes</span>
            </div>
            <div class="va-detail" id="vaDetail">
                <div class="va-empty"><strong>Select a vendor</strong><span>Use vendor code or ecosystem ID to locate the record, then view or print from each row.</span></div>
            </div>
        </section>
    </div>
</div>

<div class="va-viewer" id="vaViewer">
    <div class="va-viewer-card">
        <div class="va-viewer-head">
            <strong id="vaViewerTitle">Document</strong>
            <div style="display:flex;gap:8px">
                <a class="va-btn" id="vaViewerOpen" href="#" target="_blank" rel="noopener">Open tab</a>
                <button class="va-btn" type="button" id="vaViewerClose">Close</button>
            </div>
        </div>
        <div class="va-viewer-body"><iframe id="vaViewerFrame" title="Document viewer"></iframe></div>
    </div>
</div>

<script>
(function() {
    var EP = {
        recent: <?= json_encode(site_url('procurement/vendors/recent-activity')); ?>,
        history: <?= json_encode(site_url('procurement/vendors/purchase-history')); ?>,
        returns: <?= json_encode(site_url('procurement/vendors/return-history')); ?>,
        view: <?= json_encode(site_url('procurement/returns/documents/view')); ?>,
        filesPreview: <?= json_encode(site_url('procurement/files/preview')); ?>,
        poDoc: <?= json_encode(site_url('procurement/purchase-orders/document')); ?>,
        invDoc: <?= json_encode(site_url('procurement/invoices/document')); ?>,
        prnPdf: <?= json_encode(site_url('procurement/returns/pdf')); ?>
    };
    // Static uploads must use base_url (no index.php). site_url('/uploads/...') → 404.
    var FILE_BASE = <?= json_encode(rtrim(base_url('/'), '/')); ?>;
    var BASE = <?= json_encode(rtrim(site_url('/'), '/')); ?>;
    var VENDORS = <?= json_encode(array_values($vendors), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    var activityRows = [];
    var activeId = 0;
    var cache = {};

    function qs(s, r){ return (r || document).querySelector(s); }
    function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g, function(c){ return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[c]; }); }
    function money(v){ return '₹' + Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function label(v){ return String(v || '—').replace(/_/g, ' ').replace(/\b\w/g, function(c){ return c.toUpperCase(); }); }
    function withAuth(url){
        try {
            var params = new URLSearchParams();
            var aq = window.PROCUREMENT_AUTH_QUERY || {};
            Object.keys(aq).forEach(function(k){
                if (aq[k] != null && String(aq[k]) !== '') params.set(k, String(aq[k]));
            });
            var q = params.toString();
            if (q) url += (url.indexOf('?') >= 0 ? '&' : '?') + q;
        } catch (e) {}
        return url;
    }
    function getJson(url){
        return fetch(withAuth(url), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r){ return r.json(); });
    }
    function matchVendor(row, q){
        q = String(q || '').toLowerCase().trim();
        if (!q) return true;
        var hay = [
            row.vendor_name, row.vendor_code, row.vendor_tag_uid, row.email,
            row.last_activity_label, String(row.vendor_id || '')
        ].join(' ').toLowerCase();
        return hay.indexOf(q) >= 0;
    }

    function renderList(filter){
        var host = qs('#vaList');
        if (!host) return;
        var rows = activityRows.filter(function(r){ return matchVendor(r, filter); });
        qs('#vaListMeta').textContent = rows.length + ' vendor' + (rows.length === 1 ? '' : 's');
        if (!rows.length) {
            host.innerHTML = '<div class="va-empty"><strong>No matches</strong><span>Try another vendor code or ecosystem ID.</span></div>';
            return;
        }
        host.innerHTML = rows.map(function(r){
            return '<button type="button" class="va-item' + (Number(r.vendor_id) === Number(activeId) ? ' is-active' : '') + '" data-va-pick="' + esc(r.vendor_id) + '">' +
                '<div class="va-name">' + esc(r.vendor_name || 'Vendor') + '</div>' +
                '<div class="va-meta">Code ' + esc(r.vendor_code || '—') + ' · Eco ' + esc(r.vendor_tag_uid || '—') + '</div>' +
                '<div class="va-chips">' +
                '<span class="va-chip">PO ' + esc(r.po_count || 0) + '</span>' +
                '<span class="va-chip">INV ' + esc(r.invoice_count || 0) + '</span>' +
                '<span class="va-chip">RET ' + esc(r.return_count || 0) + '</span>' +
                '</div>' +
                '<div class="va-meta" style="margin-top:4px">' + esc(r.last_activity_label || 'Activity') + ' · ' + esc(r.last_activity_at || '—') + '</div>' +
                '</button>';
        }).join('');
    }

    function sectionTable(headers, bodyHtml, emptyMsg){
        return '<table class="va-table"><thead><tr>' + headers.map(function(h){ return '<th>' + esc(h) + '</th>'; }).join('') +
            '</tr></thead><tbody>' + (bodyHtml || ('<tr><td colspan="' + headers.length + '">' + esc(emptyMsg || 'None') + '</td></tr>')) + '</tbody></table>';
    }

    function openViewer(title, url, autoPrint){
        qs('#vaViewerTitle').textContent = title || 'Document';
        qs('#vaViewerOpen').href = url || '#';
        var frame = qs('#vaViewerFrame');
        if (frame) {
            frame.onload = function(){
                if (!autoPrint) return;
                try {
                    if (frame.contentWindow) frame.contentWindow.print();
                } catch (err) {}
            };
            frame.src = 'about:blank';
            setTimeout(function(){ frame.src = url || 'about:blank'; }, 10);
        }
        qs('#vaViewer').classList.add('is-open');
    }
    function closeViewer(){
        qs('#vaViewer').classList.remove('is-open');
        var frame = qs('#vaViewerFrame');
        if (frame) {
            frame.onload = null;
            frame.src = 'about:blank';
        }
    }

    function rowActions(viewUrl, printUrl, title){
        viewUrl = viewUrl || '';
        printUrl = printUrl || viewUrl;
        if (!viewUrl && !printUrl) return '';
        title = title || 'Document';
        return '<div class="va-row-actions">' +
            (viewUrl ? ('<button class="va-btn primary" type="button" data-va-view="' + esc(viewUrl) + '" data-va-view-title="' + esc(title) + '">View</button>') : '') +
            (printUrl ? ('<button class="va-btn" type="button" data-va-print="' + esc(printUrl) + '" data-va-view-title="' + esc(title) + '">Print</button>') : '') +
            '</div>';
    }
    function fileUrl(path){
        path = String(path || '').trim().replace(/\\/g, '/');
        if (!path) return '';
        if (/^https?:\/\//i.test(path) || path.indexOf('//') === 0) return path;
        // Never prefix static files with index.php (site_url) — that yields CI 404 pages.
        var root = FILE_BASE || (String(BASE || '').replace(/\/index\.php\/?$/i, '') || '');
        if (path.charAt(0) === '/') return root + path;
        return root + '/' + path.replace(/^\.\//, '');
    }
    function docViewUrl(documentId){
        if (!documentId) return '';
        var base = (EP.view || EP.filesPreview || '').replace(/\/$/, '');
        if (!base) return '';
        return withAuth(base + '/' + encodeURIComponent(documentId));
    }

    function prnUrl(id, forPrint){
        if (!id) return '';
        var url = EP.prnPdf.replace(/\/$/, '') + '/' + encodeURIComponent(id);
        if (forPrint) url += (url.indexOf('?') >= 0 ? '&' : '?') + 'print=1';
        return withAuth(url);
    }

    function poUrl(id, forPrint){
        if (!id) return '';
        var url = EP.poDoc.replace(/\/$/, '') + '/' + encodeURIComponent(id);
        if (forPrint) url += (url.indexOf('?') >= 0 ? '&' : '?') + 'print=1';
        return withAuth(url);
    }

    function invUrl(id, forPrint){
        if (!id) return '';
        var url = (EP.invDoc || '').replace(/\/$/, '') + '/' + encodeURIComponent(id);
        if (forPrint) url += (url.indexOf('?') >= 0 ? '&' : '?') + 'print=1';
        return withAuth(url);
    }

    function renderDetail(vendorId, pack){
        var host = qs('#vaDetail');
        if (!host) return;
        var v = pack.vendor || {};
        var hist = pack.history || {};
        var ret = pack.returns || {};
        var kpis = ret.kpis || {};
        var pos = hist.purchase_orders || [];
        var invs = hist.invoices || [];
        var items = hist.purchase_items || hist.items || [];
        var returns = ret.returns || [];
        var acks = ret.acknowledgements || [];
        var creditNotes = ret.credit_notes || [];
        var summary = hist.summary || {};

        var repl = returns.filter(function(r){
            var t = String(r.return_type || '').toLowerCase();
            var res = String(r.expected_resolution || '').toLowerCase();
            return t === 'replacement' || res === 'replacement' || res === 'repair';
        });
        var pureReturns = returns.filter(function(r){ return repl.indexOf(r) < 0; });

        host.innerHTML =
            '<div class="va-profile">' +
            '<div><h3>' + esc(v.vendor_name || 'Vendor') + '</h3>' +
            '<p>' + esc(v.email || '—') + (v.phone ? (' · ' + esc(v.phone)) : '') + '</p>' +
            '<div class="va-idrow">' +
            '<span class="va-idpill">Code <b>' + esc(v.vendor_code || '—') + '</b></span>' +
            '<span class="va-idpill">Ecosystem <b>' + esc(v.vendor_tag_uid || '—') + '</b></span>' +
            '</div></div></div>' +
            '<div class="va-kpis">' +
            '<div class="va-kpi"><span>POs</span><strong>' + esc(summary.po_count != null ? summary.po_count : pos.length) + '</strong></div>' +
            '<div class="va-kpi"><span>Invoices</span><strong>' + esc(summary.invoice_count != null ? summary.invoice_count : invs.length) + '</strong></div>' +
            '<div class="va-kpi"><span>Open returns</span><strong>' + esc(kpis.open_returns || 0) + '</strong></div>' +
            '<div class="va-kpi"><span>Credit notes</span><strong>' + esc(creditNotes.length) + '</strong></div>' +
            '</div>' +
            '<div class="va-tabs">' +
            [
                ['overview','Purchase items'],
                ['pos','Purchase orders'],
                ['invoices','Invoices'],
                ['returns','Purchase returns'],
                ['replacements','Replacements'],
                ['creditnotes','Credit notes'],
                ['acknowledgements','Acknowledgements']
            ].map(function(pair, i){
                return '<button type="button" class="va-tab' + (i === 0 ? ' active' : '') + '" data-va-tab="' + pair[0] + '">' + pair[1] + '</button>';
            }).join('') +
            '</div>' +
            '<div class="va-section active" data-va-section="overview">' +
                sectionTable(['Item','Qty','Amount','PO','Date'], items.slice(0, 40).map(function(it){
                    return '<tr><td><strong>' + esc(it.item_name || '—') + '</strong><br><small style="color:var(--m)">' + esc(it.item_code || '') + '</small></td><td>' + esc(it.qty || 0) + ' ' + esc(it.uom || '') + '</td><td>' + money(it.line_total || 0) + '</td><td>' + esc(it.po_no || '—') + '</td><td>' + esc(it.po_date || '—') + '</td></tr>';
                }).join(''), 'No purchase items') +
            '</div>' +
            '<div class="va-section" data-va-section="pos">' +
                sectionTable(['PO No','Date','Amount','Status','Vendor ack','Actions'], pos.map(function(po){
                    var title = po.po_no || ('PO #' + po.id);
                    return '<tr><td><strong>' + esc(title) + '</strong></td><td>' + esc(po.po_date || '—') + '</td><td>' + money(po.total_amount || 0) + '</td><td>' + esc(label(po.po_status || '—')) + '</td><td>' + esc(label(po.vendor_accept_status || '—')) + '</td><td class="va-actions">' + rowActions(poUrl(po.id, false), poUrl(po.id, true), title) + '</td></tr>';
                }).join(''), 'No purchase orders') +
            '</div>' +
            '<div class="va-section" data-va-section="invoices">' +
                sectionTable(['Invoice No','Date','Amount','PO','Status','Actions'], invs.map(function(inv){
                    var title = inv.invoice_no || ('INV #' + inv.id);
                    // Prefer live PO-theme invoice document (same form as PO View).
                    var url = invUrl(inv.id, false);
                    var print = invUrl(inv.id, true);
                    if (!url && inv.document_id) { url = docViewUrl(inv.document_id); print = url; }
                    if (!url && inv.attachment_path) { url = fileUrl(inv.attachment_path); print = url; }
                    return '<tr><td><strong>' + esc(title) + '</strong></td><td>' + esc(inv.invoice_date || '—') + '</td><td>' + money(inv.total_amount || 0) + '</td><td>' + esc(inv.po_no || '—') + '</td><td>' + esc(label(inv.finance_payment_status || inv.invoice_status || '—')) + '</td><td class="va-actions">' + rowActions(url, print, title) + '</td></tr>';
                }).join(''), 'No invoices') +
            '</div>' +
            '<div class="va-section" data-va-section="returns">' +
                sectionTable(['PRN','Date','Resolution','Status','Vendor','Value','Actions'], pureReturns.map(function(r){
                    var title = r.return_no || ('#' + r.id);
                    return '<tr><td><strong>' + esc(title) + '</strong></td><td>' + esc(r.return_date || '—') + '</td><td>' + esc(label(r.expected_resolution || r.return_type || '—')) + '</td><td>' + esc(label(r.return_status || '—')) + '</td><td>' + esc(label(r.vendor_accept_status || '—')) + '</td><td>' + money(r.return_value || 0) + '</td><td class="va-actions">' + rowActions(prnUrl(r.id, false), prnUrl(r.id, true), title) + '</td></tr>';
                }).join(''), 'No purchase returns') +
            '</div>' +
            '<div class="va-section" data-va-section="replacements">' +
                sectionTable(['PRN','Date','Status','Replacement GRN','RMA','Value','Actions'], repl.map(function(r){
                    var title = r.return_no || ('#' + r.id);
                    return '<tr><td><strong>' + esc(title) + '</strong></td><td>' + esc(r.return_date || '—') + '</td><td>' + esc(label(r.return_status || '—')) + '</td><td>' + esc(r.replacement_grn_no || '—') + '</td><td>' + esc(r.vendor_rma_no || r.vendor_reference_no || '—') + '</td><td>' + money(r.return_value || 0) + '</td><td class="va-actions">' + rowActions(prnUrl(r.id, false), prnUrl(r.id, true), title) + '</td></tr>';
                }).join(''), 'No replacements') +
            '</div>' +
            '<div class="va-section" data-va-section="creditnotes">' +
                sectionTable(['CN No','Date','PRN','Amount','Verify','Actions'], creditNotes.map(function(cn){
                    var title = cn.credit_note_no || ('CN #' + cn.id);
                    var url = '';
                    if (cn.document_id) url = docViewUrl(cn.document_id);
                    else if (cn.document_path) url = fileUrl(cn.document_path);
                    return '<tr><td><strong>' + esc(title) + '</strong><br><small style="color:var(--m)">' + esc(cn.document_original_name || '') + '</small></td><td>' + esc(cn.credit_note_date || '—') + '</td><td>' + esc(cn.prn_no || '—') + '</td><td>' + money(cn.total_credit_amount || cn.amount || 0) + '</td><td>' + esc(label(cn.verification_status || 'pending')) + '</td><td class="va-actions">' + rowActions(url, url, title) + '</td></tr>';
                }).join(''), 'No credit notes yet') +
            '</div>' +
            '<div class="va-section" data-va-section="acknowledgements">' +
                (acks.length ? acks.map(function(a){
                    var title = a.return_no || 'PRN';
                    return '<div class="va-card" style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start">' +
                        '<div><h4>' + esc(title) + ' · ' + esc(label(a.vendor_accept_status || 'pending')) + '</h4>' +
                        '<p><strong>Resolution:</strong> ' + esc(label(a.expected_resolution || a.return_type || '—')) +
                        ' · <strong>RMA:</strong> ' + esc(a.vendor_rma_no || a.vendor_reference_no || '—') +
                        ' · <strong>Responded:</strong> ' + esc(a.vendor_responded_at || a.vendor_accepted_at || '—') + '</p>' +
                        '<p>' + esc(a.vendor_accept_note || 'No remarks') + '</p></div>' +
                        rowActions(prnUrl(a.return_id || a.id, false), prnUrl(a.return_id || a.id, true), title) +
                        '</div>';
                }).join('') : '<div class="va-empty"><strong>No acknowledgements</strong><span>Appear after the vendor accepts a replacement PRN with acknowledgement PDF.</span></div>') +
            '</div>';
    }

    function loadVendor(id){
        activeId = Number(id);
        renderList(qs('#vaSearch') ? qs('#vaSearch').value : '');
        var host = qs('#vaDetail');
        if (host) host.innerHTML = '<div class="va-empty"><strong>Loading dossier…</strong></div>';
        if (cache[id]) { renderDetail(id, cache[id]); return; }
        Promise.all([
            getJson(EP.history.replace(/\/$/, '') + '/' + encodeURIComponent(id) + '?period=all'),
            getJson(EP.returns.replace(/\/$/, '') + '/' + encodeURIComponent(id))
        ]).then(function(parts){
            var hist = (parts[0] && parts[0].success) ? (parts[0].data || {}) : {};
            var ret = (parts[1] && parts[1].success) ? (parts[1].data || {}) : {};
            var vendor = { id: id, vendor_name: hist.vendor_name || '', vendor_code: '', vendor_tag_uid: '', email: '', phone: '' };
            (VENDORS || []).some(function(v){
                if (Number(v.id) === Number(id)) { vendor = v; return true; }
                return false;
            });
            activityRows.some(function(r){
                if (Number(r.vendor_id) === Number(id)) {
                    vendor.vendor_code = vendor.vendor_code || r.vendor_code;
                    vendor.vendor_tag_uid = vendor.vendor_tag_uid || r.vendor_tag_uid;
                    vendor.vendor_name = vendor.vendor_name || r.vendor_name;
                    return true;
                }
                return false;
            });
            if (!vendor.vendor_name && hist.vendor_name) vendor.vendor_name = hist.vendor_name;
            cache[id] = { vendor: vendor, history: hist, returns: ret };
            renderDetail(id, cache[id]);
        }).catch(function(err){
            if (host) host.innerHTML = '<div class="va-empty"><strong>Unable to load</strong><span>' + esc(err.message || 'Error') + '</span></div>';
        });
    }

    function boot(){
        getJson(EP.recent).then(function(j){
            activityRows = (j && j.success && j.data && j.data.vendors) ? j.data.vendors : [];
            if (!activityRows.length) {
                activityRows = (VENDORS || []).map(function(v){
                    return {
                        vendor_id: v.id,
                        vendor_name: v.vendor_name,
                        vendor_code: v.vendor_code,
                        vendor_tag_uid: v.vendor_tag_uid,
                        last_activity_at: v.updated_at || '',
                        last_activity_label: 'Vendor master',
                        po_count: 0, invoice_count: 0, return_count: 0, doc_count: 0
                    };
                });
            }
            renderList('');
        }).catch(function(){
            activityRows = (VENDORS || []).map(function(v){
                return {
                    vendor_id: v.id, vendor_name: v.vendor_name, vendor_code: v.vendor_code,
                    vendor_tag_uid: v.vendor_tag_uid, last_activity_at: '', last_activity_label: 'Vendor master',
                    po_count: 0, invoice_count: 0, return_count: 0, doc_count: 0
                };
            });
            renderList('');
        });
    }

    var root = qs('.va-page');
    if (root) {
        root.addEventListener('click', function(e){
            var pick = e.target.closest('[data-va-pick]');
            if (pick) { e.preventDefault(); loadVendor(pick.getAttribute('data-va-pick')); return; }
            var tab = e.target.closest('[data-va-tab]');
            if (tab) {
                e.preventDefault();
                var k = tab.getAttribute('data-va-tab');
                Array.prototype.forEach.call(root.querySelectorAll('[data-va-tab]'), function(t){ t.classList.toggle('active', t === tab); });
                Array.prototype.forEach.call(root.querySelectorAll('[data-va-section]'), function(s){ s.classList.toggle('active', s.getAttribute('data-va-section') === k); });
                return;
            }
            var viewBtn = e.target.closest('[data-va-view]');
            if (viewBtn) {
                e.preventDefault();
                openViewer(viewBtn.getAttribute('data-va-view-title') || 'Document', viewBtn.getAttribute('data-va-view'), false);
                return;
            }
            var printBtn = e.target.closest('[data-va-print]');
            if (printBtn) {
                e.preventDefault();
                var printUrl = printBtn.getAttribute('data-va-print') || '';
                // Prefer server-side print=1 when present; otherwise view then print on load.
                var autoPrint = printUrl.indexOf('print=1') < 0;
                openViewer(printBtn.getAttribute('data-va-view-title') || 'Document', printUrl, autoPrint);
                return;
            }
        });
        var search = qs('#vaSearch');
        if (search) {
            search.addEventListener('input', function(){ renderList(search.value); });
            search.focus();
        }
    }
    qs('#vaViewerClose') && qs('#vaViewerClose').addEventListener('click', closeViewer);
    qs('#vaViewer') && qs('#vaViewer').addEventListener('click', function(e){ if (e.target.id === 'vaViewer') closeViewer(); });
    boot();
})();
</script>
