<?php
$links = isset($links) && is_array($links) ? $links : array();
$events = isset($events) && is_array($events) ? $events : array();
$stats = isset($stats) && is_array($stats) ? $stats : array();
$requirement = isset($requirement) && is_array($requirement) ? $requirement : array();
$pool = isset($pool) && is_array($pool) ? $pool : array();
$unassignedNodes = isset($unassignedNodes) && is_array($unassignedNodes) ? $unassignedNodes : array();
$assignedNodes = isset($assignedNodes) && is_array($assignedNodes) ? $assignedNodes : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$filters = isset($filters) && is_array($filters) ? $filters : array();
$brandId = control_center_normalize_brand_id(isset($brandId) ? $brandId : ($filters['brand_id'] ?? ''));
$statusFilter = strtolower(trim((string) ($filters['status'] ?? '')));
$branchFilter = trim((string) ($filters['branch_id'] ?? ''));
$moduleFilter = strtolower(trim((string) ($filters['module_key'] ?? '')));
$poolView = strtolower(trim((string) (isset($poolView) ? $poolView : ($filters['pool'] ?? 'all'))));
if (!in_array($poolView, array('all', 'unassigned', 'assigned', 'links', 'events'), true)) {
    $poolView = 'all';
}
$qValue = (string) ($filters['q'] ?? '');

$baseQuery = array_filter(array(
    'brand_id' => $brandId !== '' ? $brandId : null,
    'branch_id' => $branchFilter !== '' ? $branchFilter : null,
    'module_key' => $moduleFilter !== '' ? $moduleFilter : null,
    'status' => $statusFilter !== '' ? $statusFilter : null,
    'q' => $qValue !== '' ? $qValue : null,
), static function ($v) {
    return $v !== null && $v !== '';
});

$poolUrl = static function ($view) use ($baseQuery) {
    $query = $baseQuery;
    if ($view !== '' && $view !== 'all') {
        $query['pool'] = $view;
    }
    $qs = $query ? ('?' . http_build_query($query)) : '';
    return get_uri('control-center/ios-tracking') . $qs;
};

$showUnassigned = ($poolView === 'all' || $poolView === 'unassigned');
$showAssigned = ($poolView === 'all' || $poolView === 'assigned');
$showLinks = ($poolView === 'all' || $poolView === 'links');
$showEvents = ($poolView === 'all' || $poolView === 'events');
$needIds = (int) ($requirement['required'] ?? 0);
$linkedIds = (int) ($requirement['linked'] ?? 0);
$missingIds = (int) ($requirement['missing'] ?? 0);
$poolFree = (int) ($requirement['pool_free'] ?? ($pool['unassigned'] ?? 0));
$shortfall = (int) ($requirement['shortfall'] ?? 0);

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-ios-assign'),
    "<i data-feather='plus' class='icon-14'></i> Assign IOS",
    array('class' => 'cc-btn cc-btn-primary', 'title' => 'Assign IOS', 'data-modal-lg' => '1')
);
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-ios-stack">
<div class="cc-kpi-strip cols-4 cc-bento cc-kpi-vivid-row">
    <div class="cc-kpi-card cc-kpi-vivid tone-blue">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Needed</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo $needIds; ?>">0</div>
            <div class="cc-kpi-meta">Access brand + branch + module</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="hash"></i></span>
    </div>
    <div class="cc-kpi-card cc-kpi-vivid tone-teal">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Linked</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo $linkedIds; ?>">0</div>
            <div class="cc-kpi-meta">scopes with an IOS ID</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="link"></i></span>
    </div>
    <div class="cc-kpi-card cc-kpi-vivid tone-amber">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Missing</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo $missingIds; ?>">0</div>
            <div class="cc-kpi-meta">granted, not linked yet</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="alert-circle"></i></span>
    </div>
    <div class="cc-kpi-card cc-kpi-vivid tone-rose">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Short</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo $shortfall; ?>">0</div>
            <div class="cc-kpi-meta">IDs still to add to the pool</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="minus-circle"></i></span>
    </div>
</div>

<div class="cc-kpi-strip cols-4 cc-bento cc-kpi-vivid-row">
    <a class="cc-kpi-card cc-kpi-vivid tone-sky<?php echo $poolView === 'unassigned' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('unassigned'), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Unassigned</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo (int) ($pool['unassigned'] ?? count($unassignedNodes)); ?>">0</div>
            <div class="cc-kpi-meta"><?php echo $poolFree; ?> free · show IDs</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="package"></i></span>
    </a>
    <a class="cc-kpi-card cc-kpi-vivid tone-coral<?php echo $poolView === 'assigned' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('assigned'), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Assigned</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo (int) ($pool['assigned'] ?? count($assignedNodes)); ?>">0</div>
            <div class="cc-kpi-meta">pool used · show IDs</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="check-circle"></i></span>
    </a>
    <a class="cc-kpi-card cc-kpi-vivid tone-indigo<?php echo $poolView === 'links' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('links'), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Active links</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo (int) ($stats['active'] ?? 0); ?>">0</div>
            <div class="cc-kpi-meta">CC brand + branch + module</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="share-2"></i></span>
    </a>
    <a class="cc-kpi-card cc-kpi-vivid tone-violet<?php echo $poolView === 'events' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('events'), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="cc-kpi-copy">
            <span class="cc-kpi-label">Released</span>
            <div class="cc-kpi-value cc-count" data-cc-count="<?php echo (int) ($stats['released'] ?? 0); ?>">0</div>
            <div class="cc-kpi-meta">history kept</div>
        </div>
        <span class="cc-kpi-icon" aria-hidden="true"><i data-feather="activity"></i></span>
    </a>
</div>

<div class="cc-panel">
    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/ios-tracking'); ?>" class="cc-filter-bar cc-filter-bar-compact">
            <input type="hidden" name="pool" value="<?php echo htmlspecialchars($poolView === 'all' ? '' : $poolView, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="cc-filter-row">
                <select name="brand_id" class="cc-select" aria-label="Brand">
                    <option value="0">All brands</option>
                    <?php foreach ($brands as $b) {
                        $code = trim((string) ($b['brand_code'] ?? ($b['brand_id'] ?? '')));
                        $pk = (string) ($b['id'] ?? '');
                        $value = $code !== '' ? $code : $pk;
                        if ($value === '') {
                            continue;
                        }
                        $selected = ($brandId !== '' && (
                            strcasecmp($brandId, $value) === 0
                            || strcasecmp($brandId, $pk) === 0
                            || strcasecmp($brandId, $code) === 0
                        ));
                        ?>
                        <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $selected ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string) ($b['brand_name'] ?? $b['name'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <input class="cc-input" type="text" name="branch_id" value="<?php echo htmlspecialchars($branchFilter, ENT_QUOTES, 'UTF-8'); ?>" placeholder="branch_id" aria-label="branch_id">
                <select name="module_key" class="cc-select" aria-label="Module">
                    <option value="">All modules</option>
                    <?php foreach ($modules as $mod) {
                        $mk = strtolower((string) ($mod['module_key'] ?? $mod['key'] ?? ''));
                        if ($mk === '') {
                            continue;
                        } ?>
                        <option value="<?php echo htmlspecialchars($mk, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $moduleFilter === $mk ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string) ($mod['module_name'] ?? $mod['label'] ?? $mod['name'] ?? $mk), ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <select name="status" class="cc-select" aria-label="Link status">
                    <option value="" <?php echo $statusFilter === '' ? 'selected' : ''; ?>>Link status</option>
                    <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active links</option>
                    <option value="released" <?php echo $statusFilter === 'released' ? 'selected' : ''; ?>>Released</option>
                    <option value="suspended" <?php echo $statusFilter === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                </select>
                <input class="cc-search cc-filter-search" type="search" name="q" value="<?php echo htmlspecialchars($qValue, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search IOS ID, brand, branch_id…" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/ios-tracking'); ?>">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="cc-tabs cc-settings-tabs">
    <a class="cc-tab<?php echo $poolView === 'all' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('all'), ENT_QUOTES, 'UTF-8'); ?>">All</a>
    <a class="cc-tab<?php echo $poolView === 'unassigned' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('unassigned'), ENT_QUOTES, 'UTF-8'); ?>">Unassigned IDs</a>
    <a class="cc-tab<?php echo $poolView === 'assigned' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('assigned'), ENT_QUOTES, 'UTF-8'); ?>">Assigned IDs</a>
    <a class="cc-tab<?php echo $poolView === 'links' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('links'), ENT_QUOTES, 'UTF-8'); ?>">CC links</a>
    <a class="cc-tab<?php echo $poolView === 'events' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars($poolUrl('events'), ENT_QUOTES, 'UTF-8'); ?>">Events</a>
</div>

<?php if ($showUnassigned) { ?>
<div class="cc-panel">
    <div class="cc-panel-head">
        <h2>Unassigned IOS IDs</h2>
        <span class="cc-muted-note"><?php echo count($unassignedNodes); ?> shown<?php
            $uf = (int) ($pool['unassigned_filtered'] ?? count($unassignedNodes));
            $ut = (int) ($pool['unassigned'] ?? $uf);
            echo $ut !== $uf ? ' of ' . $ut : '';
        ?></span>
    </div>
    <?php if (empty($unassignedNodes)) { ?>
        <div class="cc-empty">No unassigned IOS IDs match these filters.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th>IOS ID</th>
                        <th>Name / model</th>
                        <th>Serial</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($unassignedNodes as $node) {
                    $nodeId = trim((string) ($node['node_id'] ?? ''));
                    $name = trim((string) ($node['product_name'] ?? ''));
                    $model = trim((string) ($node['model_name'] ?? ''));
                    $label = $name !== '' ? $name : ($model !== '' ? $model : '—');
                    if ($name !== '' && $model !== '' && strcasecmp($name, $model) !== 0) {
                        $label = $name . ' · ' . $model;
                    }
                    ?>
                    <tr>
                        <td><code class="cc-brand-id-chip"><?php echo htmlspecialchars($nodeId !== '' ? $nodeId : '—', ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) (($node['serial_number'] ?? '') !== '' ? $node['serial_number'] : '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="cc-chip cc-chip-warn">unassigned</span></td>
                        <td><?php echo !empty($node['updated_at']) ? htmlspecialchars(date('d M Y H:i', strtotime($node['updated_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                        <td class="cc-col-actions">
                            <?php if ($nodeId !== '') {
                                echo modal_anchor(
                                    get_uri('control-center/modal-form-ios-assign'),
                                    'Assign',
                                    array(
                                        'class' => 'cc-btn cc-btn-sm cc-btn-primary',
                                        'title' => 'Assign IOS',
                                        'data-post-ios_node_id' => $nodeId,
                                        'data-modal-lg' => '1',
                                    )
                                );
                            } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
<?php } ?>

<?php if ($showAssigned) { ?>
<div class="cc-panel">
    <div class="cc-panel-head">
        <h2>Assigned IOS IDs</h2>
        <span class="cc-muted-note"><?php echo count($assignedNodes); ?> shown</span>
    </div>
    <?php if (empty($assignedNodes)) { ?>
        <div class="cc-empty">No assigned IOS IDs match these filters.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th>IOS ID</th>
                        <th>Name / model</th>
                        <th>Brand</th>
                        <th>branch_id</th>
                        <th>Module</th>
                        <th>Link</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($assignedNodes as $node) {
                    $nodeId = trim((string) ($node['node_id'] ?? ''));
                    $link = isset($node['link']) && is_array($node['link']) ? $node['link'] : null;
                    $name = trim((string) ($node['product_name'] ?? ($node['model_name'] ?? '')));
                    $linkId = $link ? (int) ($link['id'] ?? 0) : 0;
                    $linkStatus = $link ? strtolower((string) ($link['status'] ?? '')) : '';
                    ?>
                    <tr>
                        <td><code class="cc-brand-id-chip"><?php echo htmlspecialchars($nodeId !== '' ? $nodeId : '—', ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?php echo htmlspecialchars($name !== '' ? $name : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($link) { ?>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) ($link['brand_name'] ?: ($link['brand_id'] ?? '—')), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($link['brand_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            <?php } else { ?>
                                <span class="cc-muted-note">Not linked in CC</span>
                            <?php } ?>
                        </td>
                        <td><?php echo $link ? '<code>' . htmlspecialchars((string) ($link['branch_id'] ?? '—'), ENT_QUOTES, 'UTF-8') . '</code>' : '—'; ?></td>
                        <td><?php echo $link ? htmlspecialchars((string) ($link['module_key'] ?? '—'), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                        <td>
                            <?php if ($linkStatus !== '') { ?>
                                <span class="<?php echo control_center_status_chip_class($linkStatus); ?>"><?php echo htmlspecialchars($linkStatus, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php } else { ?>
                                <span class="cc-chip cc-chip-muted">pool only</span>
                            <?php } ?>
                        </td>
                        <td class="cc-col-actions">
                            <?php if ($linkId > 0) {
                                echo modal_anchor(
                                    get_uri('control-center/modal-form-ios-detail'),
                                    'Manage',
                                    array(
                                        'class' => 'cc-link',
                                        'title' => 'IOS link',
                                        'data-post-id' => $linkId,
                                        'data-modal-lg' => '1',
                                    )
                                );
                            } elseif ($nodeId !== '') {
                                echo modal_anchor(
                                    get_uri('control-center/modal-form-ios-assign'),
                                    'Link in CC',
                                    array(
                                        'class' => 'cc-link',
                                        'title' => 'Assign IOS',
                                        'data-post-ios_node_id' => $nodeId,
                                        'data-modal-lg' => '1',
                                    )
                                );
                            } ?>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
<?php } ?>

<?php if ($showLinks || $showEvents) { ?>
<div class="cc-overview-cols<?php echo ($showLinks && $showEvents) ? '' : ' is-single'; ?>">
    <?php if ($showLinks) { ?>
    <div class="cc-overview-col">
        <div class="cc-panel">
            <div class="cc-panel-head">
                <h2>CC links</h2>
                <span class="cc-muted-note"><?php echo count($links); ?> rows</span>
            </div>
            <?php if (empty($links)) { ?>
                <div class="cc-empty">No IOS links for these filters. Assign an unassigned ID first.</div>
            <?php } else { ?>
                <div class="table-responsive cc-glide-list">
                    <table class="cc-table cc-anim-list">
                        <thead>
                            <tr>
                                <th>IOS ID</th>
                                <th>Brand</th>
                                <th>branch_id</th>
                                <th>Module</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($links as $row) {
                            $status = strtolower((string) ($row['status'] ?? 'active'));
                            $linkId = (int) ($row['id'] ?? 0);
                            ?>
                            <tr>
                                <td><code class="cc-brand-id-chip"><?php echo htmlspecialchars((string) ($row['ios_node_id'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></code></td>
                                <td>
                                    <div class="cc-brand-cell">
                                        <strong><?php echo htmlspecialchars((string) ($row['brand_name'] ?: ($row['brand_id'] ?? '—')), ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <span><?php echo htmlspecialchars((string) ($row['brand_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </td>
                                <td><code><?php echo htmlspecialchars((string) ($row['branch_id'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></code></td>
                                <td><?php echo htmlspecialchars((string) ($row['module_key'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><span class="<?php echo control_center_status_chip_class($status); ?>"><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td class="cc-col-actions">
                                    <?php echo modal_anchor(
                                        get_uri('control-center/modal-form-ios-detail'),
                                        'Manage',
                                        array(
                                            'class' => 'cc-link',
                                            'title' => 'IOS link',
                                            'data-post-id' => $linkId,
                                            'data-modal-lg' => '1',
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
    <?php } ?>
    <?php if ($showEvents) { ?>
    <div class="cc-overview-col">
        <div class="cc-panel">
            <div class="cc-panel-head">
                <h2>Recent events</h2>
                <span class="cc-muted-note">assign / release trail</span>
            </div>
            <?php if (empty($events)) { ?>
                <div class="cc-empty">No tracking events yet.</div>
            <?php } else { ?>
                <div class="table-responsive cc-glide-list">
                    <table class="cc-table cc-anim-list">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Event</th>
                                <th>IOS</th>
                                <th>Scope</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($events as $ev) { ?>
                            <tr>
                                <td><?php echo !empty($ev['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($ev['created_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                                <td>
                                    <div class="cc-brand-cell">
                                        <strong><?php echo htmlspecialchars((string) ($ev['event_type'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <span><?php echo htmlspecialchars((string) ($ev['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </td>
                                <td><code class="cc-brand-id-chip"><?php echo htmlspecialchars((string) ($ev['ios_node_id'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></code></td>
                                <td>
                                    <?php
                                    $scopeParts = array_filter(array(
                                        trim((string) ($ev['brand_id'] ?? '')),
                                        trim((string) ($ev['branch_id'] ?? '')),
                                        trim((string) ($ev['module_key'] ?? '')),
                                    ));
                                    echo htmlspecialchars($scopeParts ? implode(' · ', $scopeParts) : '—', ENT_QUOTES, 'UTF-8');
                                    ?>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>
</div>
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'ios-tracking',
    'ccTitle' => 'IOS tracking',
    'ccSubtitle' => 'Access grants assign one IOS ID per brand, branch, and module.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => !empty($ccIsAdmin),
));
