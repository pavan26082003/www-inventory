<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Asset control centre',
    'Asset Tracking',
    'Monitor every registered physical and digital asset, its custody, coverage, service status and renewal position.',
    '<div class="ams-head-actions"><button type="button" class="ams-btn ams-btn-secondary" id="ams-tracking-refresh"><span data-icon="refresh-cw"></span>Refresh</button></div>'
);
?>

<section class="ams-asset-tracking-workspace" aria-label="Asset tracking workspace">
    <div class="ams-tracking-kpis">
        <article class="ams-tracking-kpi">
            <span class="ams-tracking-kpi-icon is-total"><span data-icon="boxes"></span></span>
            <div><small>Total registered</small><strong id="ams-tracking-total">0</strong><span>All tracked assets</span></div>
        </article>
        <article class="ams-tracking-kpi">
            <span class="ams-tracking-kpi-icon is-physical"><span data-icon="laptop"></span></span>
            <div><small>Physical assets</small><strong id="ams-tracking-physical">0</strong><span>Equipment and facilities</span></div>
        </article>
        <article class="ams-tracking-kpi">
            <span class="ams-tracking-kpi-icon is-digital"><span data-icon="cloud"></span></span>
            <div><small>Digital assets</small><strong id="ams-tracking-digital">0</strong><span>Licences and subscriptions</span></div>
        </article>
        <article class="ams-tracking-kpi">
            <span class="ams-tracking-kpi-icon is-assigned"><span data-icon="user-check"></span></span>
            <div><small>Assigned</small><strong id="ams-tracking-assigned">0</strong><span>In active custody</span></div>
        </article>
        <article class="ams-tracking-kpi">
            <span class="ams-tracking-kpi-icon is-service"><span data-icon="wrench"></span></span>
            <div><small>Attention needed</small><strong id="ams-tracking-maintenance">0</strong><span>Maintenance or service due</span></div>
        </article>
    </div>

    <section class="ams-tracking-register">
        <header class="ams-tracking-register-head">
            <div>
                <h2>Asset register</h2>
                <p>Search, filter and open a complete asset record.</p>
            </div>
            <span class="ams-tracking-result-count" id="ams-tracking-result-count">0 assets</span>
        </header>

        <div class="ams-tracking-toolbar">
            <label class="ams-tracking-search">
                <span data-icon="search"></span>
                <input type="search" id="ams-tracking-search" placeholder="Search asset ID, name, tag, serial or licence">
            </label>
            <select id="ams-tracking-nature" aria-label="Asset nature">
                <option value="">All asset types</option>
                <option value="physical">Physical</option>
                <option value="digital">Digital</option>
            </select>
            <select id="ams-tracking-assignment" aria-label="Assignment status">
                <option value="">All assignments</option>
                <option value="assigned">Assigned</option>
                <option value="unassigned">Unassigned</option>
            </select>
            <select id="ams-tracking-availability" aria-label="Availability">
                <option value="">All availability</option>
                <option value="available">Available</option>
                <option value="unavailable">Unavailable</option>
            </select>
            <select id="ams-tracking-service" aria-label="Service signal">
                <option value="">All service states</option>
                <option value="maintenance">Attention needed</option>
            </select>
            <button type="button" class="ams-btn ams-btn-secondary ams-tracking-reset" id="ams-tracking-reset">
                <span data-icon="rotate-ccw"></span>Reset
            </button>
        </div>

        <div class="ams-tracking-table-wrap">
            <table class="ams-tracking-table">
                <thead>
                <tr>
                    <th>Asset</th>
                    <th>Type &amp; category</th>
                    <th>Custody</th>
                    <th>Availability</th>
                    <th>Lifecycle</th>
                    <th>Updated</th>
                    <th class="ams-tracking-actions-col">Actions</th>
                </tr>
                </thead>
                <tbody id="ams-tracking-rows">
                <tr><td colspan="7" class="ams-empty">Loading registered assets…</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</section>

<dialog class="ams-dialog ams-tracking-detail-dialog" id="ams-asset-detail-dialog">
    <form method="dialog" id="ams-tracking-detail-form">
        <header class="ams-tracking-detail-head">
            <div class="ams-tracking-asset-identity">
                <span class="ams-tracking-nature-icon" id="ams-asset-detail-icon"><span data-icon="box"></span></span>
                <div>
                    <div class="ams-tracking-title-line">
                        <span class="ams-eyebrow" id="ams-asset-detail-eyebrow">Registered asset</span>
                        <span class="ams-chip neutral" id="ams-asset-detail-status">Available</span>
                    </div>
                    <h2 id="ams-asset-detail-title">Asset</h2>
                    <p id="ams-asset-detail-subtitle"></p>
                    <div class="ams-tracking-service-strip" id="ams-asset-detail-service-strip" hidden></div>
                </div>
            </div>
            <div class="ams-tracking-head-actions">
                <button type="button" class="ams-btn ams-btn-secondary" id="ams-asset-edit">
                    <span data-icon="pencil"></span>Edit
                </button>
                <button type="button" class="ams-icon-btn" data-asset-close aria-label="Close"><span data-icon="x"></span></button>
            </div>
        </header>

        <nav class="ams-tracking-detail-tabs" aria-label="Asset detail sections">
            <button type="button" class="active" data-tracking-tab="overview"><span data-icon="layout-dashboard"></span>Overview</button>
            <button type="button" data-tracking-tab="assignment"><span data-icon="user-check"></span>Assignment</button>
            <button type="button" data-tracking-tab="coverage"><span data-icon="shield-check"></span>Coverage</button>
            <button type="button" data-tracking-tab="documents"><span data-icon="paperclip"></span>Documents <span class="ams-tab-count" id="ams-document-count">0</span></button>
            <button type="button" data-tracking-tab="history"><span data-icon="history"></span>History</button>
        </nav>

        <div class="ams-tracking-detail-body" id="ams-asset-detail-body">
            <section class="ams-tracking-tab-panel active" data-tracking-panel="overview">
                <div id="ams-tracking-overview"></div>
            </section>
            <section class="ams-tracking-tab-panel" data-tracking-panel="assignment">
                <div id="ams-tracking-assignment-panel"></div>
            </section>
            <section class="ams-tracking-tab-panel" data-tracking-panel="coverage">
                <div id="ams-tracking-coverage-panel"></div>
            </section>
            <section class="ams-tracking-tab-panel" data-tracking-panel="documents">
                <div id="ams-tracking-documents-panel"></div>
            </section>
            <section class="ams-tracking-tab-panel" data-tracking-panel="history">
                <div id="ams-tracking-history-panel"></div>
            </section>
        </div>

        <footer class="ams-tracking-detail-footer">
            <div class="ams-tracking-operational-actions" id="ams-asset-detail-actions"></div>
            <div class="ams-tracking-edit-actions" id="ams-tracking-edit-actions" hidden>
                <button type="button" class="ams-btn ams-btn-secondary" id="ams-asset-edit-cancel">Cancel</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-asset-edit-save">
                    <span data-icon="save"></span>Save changes
                </button>
            </div>
            <button type="button" class="ams-btn ams-btn-secondary" data-asset-close id="ams-tracking-close">Close</button>
        </footer>
    </form>
</dialog>
