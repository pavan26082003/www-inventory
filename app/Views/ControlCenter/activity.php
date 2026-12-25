<?php
$activity = isset($activity) && is_array($activity) ? $activity : array();
$requests = isset($requests) && is_array($requests) ? $requests : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$filters = isset($filters) && is_array($filters) ? $filters : array();
$brandId = control_center_normalize_brand_id(isset($brandId) ? $brandId : ($filters['brand_id'] ?? ''));

ob_start();
?>
<div class="cc-panel">
    <div class="cc-panel-head"><h2>Activity</h2></div>
    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/activity'); ?>" class="cc-filter-bar">
            <div class="cc-filter-row">
                <select name="brand_id" class="cc-select" aria-label="Brand">
                    <option value="0">All brands</option>
                    <?php foreach ($brands as $b) { ?>
                        <option value="<?php echo htmlspecialchars((string) $b['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo control_center_normalize_brand_id($brandId) === control_center_normalize_brand_id($b['id'] ?? '') ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string) $b['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <input class="cc-search cc-filter-search" type="search" name="q" value="<?php echo htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search…" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/activity'); ?>">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="cc-kpi-strip cols-auto">
    <div class="cc-kpi-card tone-violet">
        <div class="cc-kpi-card-top">
            <span class="cc-kpi-icon"><i data-feather="activity"></i></span>
            <span class="cc-kpi-label">Events</span>
        </div>
        <div class="cc-kpi-value"><?php echo count($activity); ?></div>
        <div class="cc-kpi-meta">latest audit</div>
    </div>
    <div class="cc-kpi-card tone-sky">
        <div class="cc-kpi-card-top">
            <span class="cc-kpi-icon"><i data-feather="inbox"></i></span>
            <span class="cc-kpi-label">Requests</span>
        </div>
        <div class="cc-kpi-value"><?php echo count($requests); ?></div>
        <div class="cc-kpi-meta">latest ERP</div>
    </div>
</div>

<div class="cc-grid-2">
    <div class="cc-panel">
        <div class="cc-panel-head"><h2>Audit</h2></div>
        <?php if (empty($activity)) { ?>
            <div class="cc-empty">No events for this filter.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>When</th><th>Action</th><th>Brand</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($activity as $row) { ?>
                        <tr>
                            <td><?php echo !empty($row['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) ($row['action_key'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($row['module_key'] ?: 'erp'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars((string) ($row['brand_name'] ?: 'Platform'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="cc-col-actions">
                                <?php echo modal_anchor(
                                    get_uri('control-center/modal-form-activity-monitor'),
                                    'View',
                                    array(
                                        'class' => 'cc-link',
                                        'title' => 'Event',
                                        'data-post-type' => 'audit',
                                        'data-post-id' => (int) ($row['id'] ?? 0),
                                    )
                                ); ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <div class="cc-panel">
        <div class="cc-panel-head"><h2>Requests</h2></div>
        <?php if (empty($requests)) { ?>
            <div class="cc-empty">No requests for this filter.</div>
        <?php } else { ?>
            <div class="table-responsive cc-glide-list">
                <table class="cc-table cc-anim-list">
                    <thead><tr><th>When</th><th>Request</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($requests as $req) { ?>
                        <tr>
                            <td><?php echo !empty($req['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($req['created_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) ($req['request_title'] ?: $req['request_no']), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($req['brand_name'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><span class="<?php echo control_center_status_chip_class($req['request_status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($req['request_status'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-actions">
                                <?php echo modal_anchor(
                                    get_uri('control-center/modal-form-activity-monitor'),
                                    'View',
                                    array(
                                        'class' => 'cc-link',
                                        'title' => 'Request',
                                        'data-post-type' => 'request',
                                        'data-post-id' => (int) ($req['id'] ?? 0),
                                    )
                                ); ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</div>
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'activity',
    'ccTitle' => 'Activity',
    'ccSubtitle' => 'Recent audit events and ERP requests.',
    'ccActionsHtml' => '',
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
