<?php
$rows = isset($rows) && is_array($rows) ? $rows : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$filters = isset($filters) && is_array($filters) ? $filters : array();

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-access'),
    "<i data-feather='plus' class='icon-14'></i> Grant Access",
    array(
        'class' => 'cc-btn cc-btn-primary',
        'title' => 'Grant Access',
        'data-post-scope' => 'brand',
        'data-modal-lg' => '1',
    )
);
echo '<a class="cc-btn" href="' . get_uri('control-center/subscriptions') . '"><i data-feather="package" class="icon-14"></i> Subscriptions</a>';
$ccActionsHtml = ob_get_clean();

$totalApps = 0;
$totalUsers = 0;
$statusCounts = array('active' => 0, 'inactive' => 0);
foreach ($rows as $r) {
    $totalApps += (int) ($r['apps_count'] ?? 0);
    $totalUsers += (int) ($r['users_count'] ?? 0);
    $st = strtolower((string) ($r['rollup_status'] ?? ''));
    if (isset($statusCounts[$st])) { $statusCounts[$st]++; }
}
$baseAccess = get_uri('control-center/access');

ob_start();
?>
<div class="cc-kpi-strip cols-4">
    <a class="cc-kpi-card tone-amber" href="<?php echo $baseAccess; ?>">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="briefcase"></i></span><span class="cc-kpi-label">Scopes</span></div>
        <div class="cc-kpi-value"><?php echo count($rows); ?></div>
        <div class="cc-kpi-meta">brand / branch</div>
    </a>
    <a class="cc-kpi-card tone-sky" href="<?php echo get_uri('control-center/modules'); ?>">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="layers"></i></span><span class="cc-kpi-label">Apps</span></div>
        <div class="cc-kpi-value"><?php echo (int) $totalApps; ?></div>
        <div class="cc-kpi-meta">catalogue</div>
    </a>
    <a class="cc-kpi-card tone-violet" href="<?php echo get_uri('control-center/roles'); ?>">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="users"></i></span><span class="cc-kpi-label">Users</span></div>
        <div class="cc-kpi-value"><?php echo (int) $totalUsers; ?></div>
        <div class="cc-kpi-meta">user access</div>
    </a>
    <a class="cc-kpi-card tone-emerald" href="<?php echo $baseAccess; ?>?status=active">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="check-circle"></i></span><span class="cc-kpi-label">Active</span></div>
        <div class="cc-kpi-value"><?php echo (int) $statusCounts['active']; ?></div>
        <div class="cc-kpi-meta">scopes live</div>
    </a>
</div>
<div class="cc-panel">
    <div class="cc-panel-head">
        <h2>Brand &amp; branch module access</h2>
    </div>

    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/access'); ?>" class="cc-filter-bar cc-filter-bar-compact">
            <div class="cc-filter-row">
                <select name="brand_id" id="cc-access-filter-brand" class="cc-select" aria-label="Brand">
                    <option value="0">All brands</option>
                    <?php foreach ($brands as $b) {
                        $optionBrand = (string) (($b['brand_code'] ?? '') !== '' ? $b['brand_code'] : ($b['id'] ?? ''));
                        ?>
                        <option value="<?php echo htmlspecialchars($optionBrand, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (control_center_normalize_brand_id($filters['brand_id'] ?? '') === control_center_normalize_brand_id($optionBrand) || control_center_normalize_brand_id($filters['brand_id'] ?? '') === control_center_normalize_brand_id($b['id'] ?? '')) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string) $b['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <select name="branch_id" id="cc-access-filter-branch" class="cc-select" aria-label="Branch">
                    <?php if (!empty($filters['branch_id'])) { ?>
                        <option value="<?php echo htmlspecialchars((string) $filters['branch_id'], ENT_QUOTES, 'UTF-8'); ?>" selected>
                            <?php echo htmlspecialchars((string) $filters['branch_id'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <select name="module" class="cc-select" aria-label="Application">
                    <option value="">All apps</option>
                    <?php foreach ($modules as $m) { ?>
                        <option value="<?php echo htmlspecialchars((string) $m['module_key'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo strcasecmp((string) ($filters['module'] ?? ''), (string) $m['module_key']) === 0 ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string) $m['module_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <select name="status" class="cc-select" aria-label="Status">
                    <option value="">All statuses</option>
                    <?php foreach (array('active', 'inactive', 'disabled', 'removed') as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo (($filters['status'] ?? '') === $st) ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php } ?>
                </select>
                <input class="cc-search cc-search-wide" type="search" name="q" value="<?php echo htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Brand, user, email…" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/access'); ?>">Reset</a>
            </div>
            <input type="hidden" name="access_level" value="<?php echo htmlspecialchars((string) ($filters['access_level'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
        </form>
    </div>

    <?php if (empty($rows)) { ?>
        <div class="cc-empty">No brand/branch access matches these filters. Use <strong>Grant Access</strong> or <strong>Edit</strong> a brand to add modules.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th>Brand</th>
                        <th>Branch</th>
                        <th>Owner</th>
                        <th>Applications</th>
                        <th class="cc-col-num">Users</th>
                        <th class="cc-col-status">Status</th>
                        <th class="cc-col-date">Updated</th>
                        <th class="cc-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) {
                        $appsList = isset($row['apps_list']) && is_array($row['apps_list']) ? $row['apps_list'] : array();
                        $appsCount = (int) ($row['apps_count'] ?? count($appsList));
                        $shown = array_slice($appsList, 0, 2);
                        $more = max(0, $appsCount - count($shown));
                        $ownerId = (int) ($row['owner_user_id'] ?? 0);
                        $ownerName = function_exists('control_center_user_display_label')
                            ? control_center_user_display_label(array(
                                'display_name' => $row['owner_name'] ?? '',
                                'email' => $row['owner_email'] ?? '',
                            ), $ownerId)
                            : trim((string) ($row['owner_name'] ?? ($row['owner_email'] ?? '')));
                        if ($ownerName === '' && $ownerId > 0) {
                            $ownerName = control_center_grid_id_for_user($ownerId) ?: 'Unmapped user';
                        }
                        $branchLabel = trim((string) ($row['branch_name'] ?? ''));
                        if (function_exists('control_center_branch_ids_label')) {
                            $branchLabel = control_center_branch_ids_label($row['branch_id'] ?? '');
                        } elseif ($branchLabel === '' || empty($row['branch_id'])) {
                            $branchLabel = 'No branches';
                        }
                        $editBrandId = (string) (($row['brand_code'] ?? '') !== '' ? $row['brand_code'] : ($row['brand_id'] ?? ''));
                        $brandLabel = (string) ($row['brand_name'] ?? 'Brand');
                        ?>
                        <tr class="cc-row-open" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Open ' . $brandLabel, ENT_QUOTES, 'UTF-8'); ?>">
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars($brandLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($row['brand_code'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($branchLabel, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php if ($ownerId > 0) { ?>
                                    <div class="cc-brand-cell">
                                        <strong><?php echo htmlspecialchars($ownerName, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <span><?php echo htmlspecialchars((string) (control_center_grid_id_for_user($ownerId) ?: '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                <?php } else { ?>
                                    <span class="cc-muted">—</span>
                                <?php } ?>
                            </td>
                            <td>
                                <?php if (empty($appsList)) { ?>
                                    <span class="cc-muted">No apps</span>
                                <?php } else { ?>
                                    <div class="cc-chip-row">
                                        <?php foreach ($shown as $appName) { ?>
                                            <span class="cc-chip"><?php echo htmlspecialchars((string) $appName, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php } ?>
                                        <?php if ($more > 0) { ?>
                                            <span class="cc-chip">+<?php echo (int) $more; ?></span>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </td>
                            <td class="cc-col-num"><?php echo (int) ($row['users_count'] ?? 0); ?></td>
                            <td class="cc-col-status"><span class="<?php echo control_center_status_chip_class($row['rollup_status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($row['rollup_status'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-date"><?php echo !empty($row['updated_at']) && strtotime($row['updated_at']) > 86400 ? htmlspecialchars(date('d M Y', strtotime($row['updated_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td class="cc-col-actions">
                                <div class="cc-action-row">
                                    <?php
                                    echo modal_anchor(
                                        get_uri('control-center/modal-form-access'),
                                        'Edit',
                                        array(
                                            'class' => 'cc-btn cc-btn-ghost cc-btn-sm',
                                            'title' => 'Edit brand / branch access',
                                            'data-post-brand_id' => $editBrandId,
                                            'data-post-branch_id' => (string) ($row['branch_id'] ?? ''),
                                            'data-post-edit_brand' => '1',
                                            'data-modal-lg' => '1',
                                        )
                                    );
                                    ?>
                                    <button type="button"
                                        class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger"
                                        data-cc-delete="access"
                                        data-scope="brand_branch"
                                        data-brand-id="<?php echo htmlspecialchars($editBrandId, ENT_QUOTES, 'UTF-8'); ?>"
                                        data-branch-id="<?php echo htmlspecialchars((string) ($row['branch_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                        data-title="Delete access"
                                        data-confirm="<?php echo htmlspecialchars('Delete access for ' . $brandLabel . ' · ' . $branchLabel . '?', ENT_QUOTES, 'UTF-8'); ?>">
                                        Delete
                                    </button>
                                    <span class="cc-row-open-trigger">
                                        <?php
                                        echo modal_anchor(
                                            get_uri('control-center/modal-form-access-detail'),
                                            'Details',
                                            array(
                                                'title' => $brandLabel,
                                                'data-post-brand_id' => $editBrandId,
                                                'data-modal-lg' => '1',
                                            )
                                        );
                                        ?>
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>
<script>
(function ($) {
    if (!$) { return; }
    var branchesUrl = <?php echo json_encode(isset($brandBranchesUrl) ? $brandBranchesUrl : get_uri('api/v1/control-center/brand-branches')); ?>;
    var selectedBranch = <?php echo json_encode((string) ($filters['branch_id'] ?? '')); ?>;
    function fillFilterBranches(brandId, selected) {
        var $sel = $('#cc-access-filter-branch').empty().append('<option value="">All branch scopes</option>');
        if (!brandId || brandId === '0') { return; }
        $.getJSON(branchesUrl, { brand_id: brandId }).done(function (res) {
            var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
            rows.forEach(function (b) {
                var id = String(b.id || '');
                var name = b.branch_name || b.branch_code || id;
                var $opt = $('<option/>').val(id).text(name);
                if (selected && selected === id) { $opt.prop('selected', true); }
                $sel.append($opt);
            });
        });
    }
    $('#cc-access-filter-brand').on('change', function () {
        fillFilterBranches($(this).val(), '');
    });
    if ($('#cc-access-filter-brand').val()) {
        fillFilterBranches($('#cc-access-filter-brand').val(), selectedBranch);
    }
})(window.jQuery);
</script>
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'access',
    'ccTitle' => 'Access',
    'ccSubtitle' => 'Only scopes stored in the access table. branch_id is a JSON list of branch ids for that grant.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
