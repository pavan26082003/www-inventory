<?php
/**
 * Legacy page key: redirect UI to Return Requests.
 * Kept so old bookmarks / notifications still work.
 */
$hasInventory = !empty($has_inventory);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}
?>
<div class="prn-redirect" style="padding:24px;max-width:720px;margin:0 auto;color:var(--text,#0f172a);">
    <h2 style="margin:0 0 8px;font-size:20px;">Purchase Returns moved</h2>
    <p style="margin:0 0 16px;color:var(--muted,#64748b);line-height:1.5;">
        Returns are now two pages: <strong>Return Requests</strong> (review &amp; accept)
        and <strong>PRN Queue</strong> (vendor / Inventory / Finance).
    </p>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button class="proc-btn primary" type="button" data-proc-go-page="return-requests" style="padding:8px 12px;border-radius:6px;border:0;background:var(--brand,#25346f);color:#fff;font-weight:600;cursor:pointer;">Open Return Requests</button>
        <button class="proc-btn" type="button" data-proc-go-page="prn-queue" style="padding:8px 12px;border-radius:6px;border:1px solid var(--line,#e2e8f0);background:var(--card,#fff);font-weight:600;cursor:pointer;">Open PRN Queue</button>
    </div>
</div>
<script>
(function(){
    // Auto-jump to Return Requests so old nav still feels one-click.
    if (typeof window.procurementLoadPage === 'function') {
        setTimeout(function() {
            window.procurementLoadPage('return-requests', typeof findNav === 'function' ? findNav('return-requests') : null);
        }, 50);
    }
})();
</script>
