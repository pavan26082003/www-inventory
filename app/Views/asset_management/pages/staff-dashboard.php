<?php
/**
 * staff-dashboardView
 * Staff self-service operations dashboard. Uses the existing staff stats endpoint.
 */
require_once __DIR__ . '/_helpers.php';
?>
<div id="ams-dashboard-root" data-ams-role="staff">
    <header class="ams-staff-head">
        <div class="ams-staff-title-block">
            <span class="ams-staff-eyebrow">Employee workspace</span>
            <h1>My asset desk</h1>
            <p>Review assigned-asset service activity and start available self-service workflows.</p>
        </div>
        <button type="button" class="ams-btn ams-btn-primary ams-staff-primary-action" data-page-jump="request-assets">
            <span data-icon="package-plus"></span>Request asset
        </button>
    </header>

    <section class="ams-staff-summary" aria-label="My service summary">
        <article class="ams-staff-metric ams-staff-metric-primary"><span class="ams-staff-metric-icon"><span data-icon="inbox"></span></span><div><small>Open requests</small><strong id="ams-dash-my-open">0</strong><span>Active service items</span></div></article>
        <article class="ams-staff-metric"><span class="ams-staff-metric-icon"><span data-icon="wrench"></span></span><div><small>Repairs</small><strong id="ams-dash-repairs">0</strong><span>Open service work</span></div></article>
        <article class="ams-staff-metric"><span class="ams-staff-metric-icon"><span data-icon="arrow-left-right"></span></span><div><small>Transfers</small><strong id="ams-dash-transfers">0</strong><span>Custody changes</span></div></article>
        <article class="ams-staff-metric ams-staff-metric-alert"><span class="ams-staff-metric-icon"><span data-icon="shield-alert"></span></span><div><small>High priority</small><strong id="ams-dash-high">0</strong><span>Needs attention</span></div></article>
    </section>

    <div class="ams-staff-layout">
        <section class="ams-staff-panel ams-staff-workload">
            <header class="ams-staff-panel-head"><div><span class="ams-staff-panel-kicker">Current workload</span><h2>Items requiring follow-up</h2><p>Live service records associated with your account.</p></div></header>
            <div class="ams-staff-work-list">
                <div class="ams-staff-work-item">
                    <span class="ams-staff-work-icon"><span data-icon="inbox"></span></span>
                    <div><strong>Open requests</strong><small>Requests and service items still in progress</small></div>
                    <span id="ams-staff-open-summary">0</span>
                </div>
                <div class="ams-staff-work-item ams-staff-work-item-alert">
                    <span class="ams-staff-work-icon"><span data-icon="shield-alert"></span></span>
                    <div><strong>High-priority items</strong><small>Records currently marked for urgent review</small></div>
                    <span id="ams-staff-high-summary">0</span>
                </div>
            </div>
        </section>

        <section class="ams-staff-panel ams-staff-profile-panel">
            <header class="ams-staff-panel-head"><div><span class="ams-staff-panel-kicker">Account context</span><h2>Asset profile</h2><p>Identity used for custody and approvals.</p></div></header>
            <dl class="ams-staff-profile" id="ams-dash-profile">
                <div><dt>Name</dt><dd><?= ams_safe($module_user['full_name'] ?? '—') ?></dd></div>
                <div><dt>Employee code</dt><dd><?= ams_safe($module_user['employee_code'] ?? '—') ?></dd></div>
                <div><dt>Department</dt><dd><?= ams_safe($module_user['department_name'] ?? '—') ?></dd></div>
                <div><dt>Branch</dt><dd><?= ams_safe($module_user['branch_name'] ?? '—') ?></dd></div>
            </dl>
        </section>

        <section class="ams-staff-panel ams-staff-actions-panel">
            <header class="ams-staff-panel-head"><div><span class="ams-staff-panel-kicker">Self service</span><h2>Available actions</h2><p>Start or review the workflows available to you.</p></div></header>
            <div class="ams-staff-actions">
                <button type="button" class="ams-staff-action ams-staff-action-featured" data-page-jump="request-assets"><span class="ams-staff-action-icon" data-icon="package-plus"></span><span><strong>Request asset</strong><small>Submit a new asset request</small></span></button>
                <button type="button" class="ams-staff-action" data-page-jump="my-assets"><span class="ams-staff-action-icon" data-icon="laptop"></span><span><strong>My assets</strong><small>View assigned custody</small></span></button>
                <button type="button" class="ams-staff-action" data-page-jump="transfer-request"><span class="ams-staff-action-icon" data-icon="arrow-left-right"></span><span><strong>Transfer request</strong><small>Move an assigned asset</small></span></button>
                <button type="button" class="ams-staff-action" data-page-jump="renewal-and-repairs"><span class="ams-staff-action-icon" data-icon="wrench"></span><span><strong>Repairs &amp; renewals</strong><small>Service or renew assigned assets</small></span></button>
                <button type="button" class="ams-staff-action" data-page-jump="damage-loss"><span class="ams-staff-action-icon" data-icon="shield-alert"></span><span><strong>Damage &amp; loss</strong><small>File an incident report</small></span></button>
                <button type="button" class="ams-staff-action" data-page-jump="exit-clearance"><span class="ams-staff-action-icon" data-icon="door-open"></span><span><strong>Exit clearance</strong><small>Start the return checklist</small></span></button>
            </div>
        </section>
    </div>
</div>
