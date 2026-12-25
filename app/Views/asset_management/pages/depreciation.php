<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Governance',
    'Depreciation',
    'Estimated book value and straight-line depreciation for tracked assets with cost data.',
    '<div class="ams-head-actions"><button type="button" class="ams-btn ams-btn-secondary" id="ams-depr-refresh"><span data-icon="refresh-cw"></span>Refresh</button></div>'
);
?>
<div id="ams-depreciation-root">
    <div class="ams-stat-row ams-stat-row-4">
        <article class="ams-stat-card"><span class="ams-stat-icon total"><span data-icon="boxes"></span></span><div><small>Assets with cost</small><strong id="ams-depr-count">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon pending"><span data-icon="wallet"></span></span><div><small>Total cost</small><strong id="ams-depr-cost">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon approved"><span data-icon="trending-down"></span></span><div><small>Est. depreciation</small><strong id="ams-depr-accum">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon pending"><span data-icon="landmark"></span></span><div><small>Book value</small><strong id="ams-depr-book">0</strong></div></article>
    </div>
    <div class="ams-filterbar-wide">
        <label class="ams-search"><span data-icon="search"></span><input type="search" id="ams-depr-search" placeholder="Search asset or category"></label>
        <label><span class="ams-sr-only">Useful life (years)</span>
            <select id="ams-depr-life" aria-label="Useful life years">
                <option value="3">3 year life</option>
                <option value="5" selected>5 year life</option>
                <option value="7">7 year life</option>
                <option value="10">10 year life</option>
            </select>
        </label>
    </div>
    <?php ams_table_shell('ams-depr-rows', array('Asset', 'Category', 'Cost', 'Age (yrs)', 'Accum. depr.', 'Book value')); ?>
</div>
