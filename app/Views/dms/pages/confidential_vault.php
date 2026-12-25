<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php

$headerActions = ''
    . '<button type="button" class="dms-btn dms-btn-ghost" data-dms-vault-lock>Lock vault</button>'
    . '<button type="button" class="dms-btn dms-btn-primary" data-dms-vault-add-open>+ Add documents</button>';
?>
<section class="dms-page" data-dms-page="confidential-vault">
<?= $dmsUi->pageHeader('Secure workspace', 'Confidential Vault', 'PIN-protected documents stay here only — they are hidden from Document Library until you remove them from the vault.', $headerActions); ?>

<div class="dms-section-card">
    <div class="dms-section-card-head">
        <div>
            <h3 class="dms-section-card-title">Vault documents</h3>
            <p class="dms-section-card-desc" data-dms-vault-module-status>Loading vault…</p>
        </div>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-vault-module-refresh>Refresh</button>
    </div>
    <div class="dms-section-card-body">
        <div data-dms-vault-module-list data-dms-scroll-panel class="dms-text-muted-sm">Loading…</div>
    </div>
</div>

<div data-dms-vault-add-panel hidden style="margin-top:14px;" class="dms-section-card">
    <div class="dms-section-card-head">
        <div>
            <h3 class="dms-section-card-title">Add from Document Library</h3>
            <p class="dms-section-card-desc">Selected documents move into the vault and disappear from Document Library.</p>
        </div>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-vault-add-close>Close</button>
    </div>
    <div class="dms-section-card-body">
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
            <input type="search" class="dms-input" data-dms-vault-add-search placeholder="Search title or document no…" style="flex:1;min-width:180px;">
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-vault-add-refresh>Refresh</button>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-vault-add-confirm>Add selected</button>
        </div>
        <div data-dms-vault-add-list class="dms-text-muted-sm">Loading documents…</div>
    </div>
</div>
</section>
