<?php
require_once __DIR__ . '/_helpers.php';
$opsType = 'warranty';
$eyebrow = 'Asset services';
$title = 'Warranty';
$description = 'Admin-only warranty coverage and claim management for registered assets.';
$ctaLabel = 'Create warranty claim';
$ctaIcon = 'shield-check';
?>
<div class="ams-page" id="ams-lifecycle-root" data-ams-lifecycle="staff-warranty">
    <header class="ams-page-header">
        <div>
            <span class="ams-eyebrow"><?= ams_safe($eyebrow) ?></span>
            <h1><?= ams_safe($title) ?></h1>
            <p><?= ams_safe($description) ?></p>
        </div>
        <div class="ams-page-actions">
            <button type="button" class="ams-btn ams-btn-primary" id="ams-sw-request"><span data-icon="shield-check"></span><?= ams_safe($ctaLabel) ?></button>
        </div>
    </header>

    <div class="ams-table-wrap">
        <table class="ams-table">
            <thead>
                <tr>
                    <th>Asset</th>
                    <th>Warranty</th>
                    <th>Provider</th>
                    <th>Valid until</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="ams-sw-rows">
                <tr><td colspan="5" class="ams-empty">Loading warranty coverage…</td></tr>
            </tbody>
        </table>
    </div>
</div>
<?php
$isStaffRole = false;
require __DIR__ . '/_ops-ticket-dialog.php';
?>
