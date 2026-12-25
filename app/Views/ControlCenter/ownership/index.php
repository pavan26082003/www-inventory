<?php
$history = isset($history) && is_array($history) ? $history : array();
$search = isset($search) ? (string) $search : '';
$transferCount = (int) ($transferCount ?? 0);
$recorded = count($history);

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-owner-transfer'),
    "<i data-feather='repeat' class='icon-14'></i> Transfer ownership",
    array('class' => 'cc-btn cc-btn-primary', 'title' => 'Transfer ownership', 'data-modal-lg' => '1')
);
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-kpi-strip cols-auto">
    <div class="cc-kpi-card tone-sky">
        <div class="cc-kpi-card-top">
            <span class="cc-kpi-icon"><i data-feather="repeat"></i></span>
            <span class="cc-kpi-label">Transfers</span>
        </div>
        <div class="cc-kpi-value"><?php echo $transferCount; ?></div>
        <div class="cc-kpi-meta">completed owner changes</div>
    </div>
    <div class="cc-kpi-card tone-indigo">
        <div class="cc-kpi-card-top">
            <span class="cc-kpi-icon"><i data-feather="clock"></i></span>
            <span class="cc-kpi-label">History</span>
        </div>
        <div class="cc-kpi-value"><?php echo (int) $recorded; ?></div>
        <div class="cc-kpi-meta"><?php echo $search !== '' ? 'matching this search' : 'rows on record'; ?></div>
    </div>
</div>
<div class="cc-panel">
    <div class="cc-panel-head"><h2>Owner history</h2></div>
    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/ownership'); ?>" class="cc-filter-bar">
            <div class="cc-filter-bar-top"><strong>Filters</strong></div>
            <div class="cc-filter-grid">
                <div class="cc-field cc-field-grow">
                    <label>Search</label>
                    <input class="cc-search" type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Brand, owner name, or email">
                </div>
                <div class="cc-filter-actions">
                    <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply filters</button>
                    <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/ownership'); ?>">Reset</a>
                </div>
            </div>
        </form>
    </div>
    <?php if (!$history) { ?>
        <div class="cc-empty">No ownership records match these filters.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Brand</th>
                        <th>From</th>
                        <th>To</th>
                        <th>By</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($history as $row) {
                    $fromGrid = trim((string) ($row['from_grid_id'] ?? ''));
                    $toGrid = trim((string) ($row['to_grid_id'] ?? ''));
                    $fromName = trim((string) ($row['from_name'] ?? ''));
                    $toName = trim((string) ($row['to_name'] ?? ''));
                    $byName = trim((string) ($row['by_name'] ?? ''));
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) ($row['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <div class="cc-brand-cell">
                                <strong><?php echo htmlspecialchars((string) ($row['brand_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                                <span><?php echo htmlspecialchars((string) ($row['brand_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </td>
                        <td>
                            <?php if ($fromGrid !== '' || $fromName !== '') { ?>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars($fromName !== '' ? $fromName : $fromGrid, ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($row['from_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            <?php } else { echo '—'; } ?>
                        </td>
                        <td>
                            <div class="cc-brand-cell">
                                <strong><?php echo htmlspecialchars($toName !== '' ? $toName : $toGrid, ENT_QUOTES, 'UTF-8'); ?></strong>
                                <span><?php echo htmlspecialchars((string) ($row['to_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($byName !== '' ? $byName : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) ($row['transfer_note'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
<?php
$ccBodyHtml = ob_get_clean();
echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'ownership',
    'ccTitle' => 'Ownership',
    'ccSubtitle' => 'Transfer a brand to another user. Each change is kept in the owner history.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
