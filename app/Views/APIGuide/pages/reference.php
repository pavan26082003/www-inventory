<style>
.ag-erp-software-stack{display:block;padding:0;gap:0}
.ag-erp-software-stack:hover{background:transparent}
.ag-erp-software-stack-head,.ag-erp-software-stack-child{display:flex;align-items:center;gap:12px;padding:10px 12px;color:inherit;text-decoration:none}
.ag-erp-software-stack-head:hover,.ag-erp-software-stack-child:hover{background:var(--soft)}
.ag-erp-software-stack-head>span,.ag-erp-software-stack-child>span{flex:1;min-width:0}
.ag-erp-software-stack-head strong,.ag-erp-software-stack-child strong,.ag-erp-software-stack-head small,.ag-erp-software-stack-child small{display:block}
.ag-erp-software-stack-head small,.ag-erp-software-stack-child small{font-family:Consolas,monospace;font-size:10px;color:var(--muted);margin-top:3px}
.ag-erp-software-stack-body{border-top:1px solid var(--line)}
.ag-erp-software-stack-child{padding-left:28px}
.ag-erp-software-stack-child + .ag-erp-software-stack-child{border-top:1px solid var(--line)}
</style>
<section>
    <p class="ag-eyebrow">API REFERENCE</p>
    <h1>API Reference</h1>

    <?php if (!empty($isNormalUserView)): ?>
        <p class="ag-lead">
            Browse platform APIs available to your account.
        </p>
    <?php else: ?>
        <p class="ag-lead">
            Browse the ERP APIs available to this account.
        </p>
    <?php endif; ?>

    <?php
    /*
     * Normal User preview:
     * Do not show or mention ERP anywhere in the center API Reference panel.
     *
     * Customer / Developer / Admin:
     * Show ERP modules already filtered by backend subscription/access rules.
     */
    ?>
    <?php if (empty($isNormalUserView)): ?>

        <h2>ERP</h2>

        <?php
        /*
         * ERP software cards are inserted by the catalogue API.
         * An empty list here is not an authorized zero-module result.
         */
        ?>
        <div data-ag-catalog-reference>
            <div class="ag-note" data-ag-catalog-status>Loading catalogue…</div>
        </div>

    <?php endif; ?>
</section>
