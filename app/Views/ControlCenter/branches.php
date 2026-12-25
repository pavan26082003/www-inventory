<?php
$ccIsAdmin = !empty($ccIsAdmin);
$branches = isset($branches) && is_array($branches) ? $branches : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$filters = isset($filters) && is_array($filters) ? $filters : array();
$branchStats = isset($branchStats) && is_array($branchStats) ? $branchStats : array();

$totalBranches = (int) ($branchStats['total'] ?? count($branches));
$activeBranches = (int) ($branchStats['active'] ?? 0);
$inactiveBranches = (int) ($branchStats['inactive'] ?? 0);
$headOffices = (int) ($branchStats['head_offices'] ?? 0);
$baseBranches = get_uri('control-center/branches');

$kpiCards = array(
    array('label' => 'Branches', 'value' => $totalBranches, 'icon' => 'git-branch', 'tone' => 'sky', 'meta' => 'total locations', 'href' => $baseBranches),
    array('label' => 'Active', 'value' => $activeBranches, 'icon' => 'check-circle', 'tone' => 'emerald', 'meta' => 'live branches', 'href' => $baseBranches . '?status=active'),
    array('label' => 'Inactive', 'value' => $inactiveBranches, 'icon' => 'minus-circle', 'tone' => 'indigo', 'meta' => 'not live', 'href' => $baseBranches . '?status=inactive'),
    array('label' => 'Head offices', 'value' => $headOffices, 'icon' => 'home', 'tone' => 'violet', 'meta' => 'HQ branches', 'href' => $baseBranches),
);

ob_start();
$addBranchBrandId = control_center_normalize_brand_id($filters['brand_id'] ?? '');
$selectedBranchId = function_exists('control_center_normalize_branch_pk')
    ? control_center_normalize_branch_pk($_GET['selected_branch'] ?? '')
    : strtoupper(trim((string) ($_GET['selected_branch'] ?? '')));
echo modal_anchor(
    get_uri('control-center/modal-form-branch'),
    "<i data-feather='plus' class='icon-14'></i> Add Branch",
    array(
        'class' => 'cc-btn cc-btn-primary',
        'title' => 'Add Branch',
        'data-post-brand_id' => $addBranchBrandId !== '' ? $addBranchBrandId : '',
        'data-modal-lg' => '1',
    )
);
echo '<a class="cc-btn" href="' . get_uri('control-center/brands') . '"><i data-feather="briefcase" class="icon-14"></i> Brands</a>';
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-kpi-strip cols-auto">
    <?php foreach ($kpiCards as $card) { ?>
        <a class="cc-kpi-card tone-<?php echo htmlspecialchars($card['tone'], ENT_QUOTES, 'UTF-8'); ?>" href="<?php echo htmlspecialchars($card['href'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="cc-kpi-card-top">
                <span class="cc-kpi-icon"><i data-feather="<?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                <span class="cc-kpi-label"><?php echo htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="cc-kpi-value"><?php echo (int) $card['value']; ?></div>
            <div class="cc-kpi-meta"><?php echo htmlspecialchars($card['meta'], ENT_QUOTES, 'UTF-8'); ?></div>
        </a>
    <?php } ?>
</div>
<div class="cc-panel">
    <div class="cc-panel-head">
        <h2>Branch directory</h2>
    </div>
    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/branches'); ?>" class="cc-filter-bar cc-filter-bar-compact">
            <div class="cc-filter-row">
                <select name="brand_id" class="cc-select" aria-label="Brand">
                    <option value="">All brands</option>
                    <?php foreach ($brands as $b) {
                        $optionBrand = control_center_normalize_brand_id($b['brand_code'] ?? ($b['brand_id'] ?? ''));
                        if ($optionBrand === '' || ctype_digit($optionBrand)) {
                            continue;
                        }
                        $selected = control_center_normalize_brand_id($filters['brand_id'] ?? '') === $optionBrand
                            || control_center_normalize_brand_id($filters['brand_id'] ?? '') === control_center_normalize_brand_id($b['id'] ?? '');
                        ?>
                        <option value="<?php echo htmlspecialchars($optionBrand, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $selected ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string) $b['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <select name="status" class="cc-select" aria-label="Status">
                    <option value="">All statuses</option>
                    <?php foreach (array('active', 'inactive') as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo (($filters['status'] ?? '') === $st) ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php } ?>
                </select>
                <input class="cc-search cc-search-wide" type="search" name="q" value="<?php echo htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Branch, brand, or city…" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/branches'); ?>">Reset</a>
            </div>
        </form>
    </div>
    <?php if (empty($branches)) { ?>
        <div class="cc-empty">No branches match these filters.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th>Branch</th>
                        <th>Branch code</th>
                        <th>Brand</th>
                        <th>City</th>
                        <th class="cc-col-num">Apps</th>
                        <th class="cc-col-num">Users</th>
                        <th class="cc-col-status">Status</th>
                        <th class="cc-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($branches as $branch) {
                        $branchName = (string) ($branch['branch_name'] ?? '');
                        $rowBranchId = strtoupper(trim((string) ($branch['id'] ?? '')));
                        $rowSelected = ($selectedBranchId !== '' && $rowBranchId === $selectedBranchId);
                        ?>
                        <tr class="cc-row-open<?php echo $rowSelected ? ' is-selected' : ''; ?>" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Edit ' . $branchName, ENT_QUOTES, 'UTF-8'); ?>" data-branch-id="<?php echo htmlspecialchars($rowBranchId, ENT_QUOTES, 'UTF-8'); ?>">
                            <td>
                                <div class="cc-brand-cell">
                                    <strong>
                                        <?php echo htmlspecialchars($branchName, ENT_QUOTES, 'UTF-8'); ?>
                                        <?php if (!empty($branch['is_head_office'])) { ?>
                                            <span class="cc-chip">HO</span>
                                        <?php } ?>
                                    </strong>
                                    <span><?php echo htmlspecialchars((string) (($branch['id'] ?? '') !== '' ? $branch['id'] : '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td>
                                <code class="cc-brand-id-chip"><?php echo htmlspecialchars((string) (($branch['branch_code'] ?? '') !== '' ? $branch['branch_code'] : '—'), ENT_QUOTES, 'UTF-8'); ?></code>
                            </td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) ($branch['brand_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) ($branch['brand_code'] ?: ''), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars((string) ($branch['city'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="cc-col-num"><?php echo (int) ($branch['app_count'] ?? 0); ?></td>
                            <td class="cc-col-num"><?php echo (int) ($branch['user_count'] ?? 0); ?></td>
                            <td class="cc-col-status"><span class="<?php echo control_center_status_chip_class($branch['status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($branch['status'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-actions">
                                <div class="cc-action-row">
                                    <?php echo modal_anchor(
                                        get_uri('control-center/modal-form-branch'),
                                        'Edit',
                                        array('class' => 'cc-btn cc-btn-ghost cc-btn-sm', 'title' => 'Edit Branch', 'data-post-id' => (string) ($branch['id'] ?? ''), 'data-modal-lg' => '1')
                                    ); ?>
                                    <button type="button"
                                        class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger"
                                        data-cc-delete="branch"
                                        data-branch-id="<?php echo htmlspecialchars((string) ($branch['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                        data-title="Delete branch"
                                        data-confirm="<?php echo htmlspecialchars('Delete ' . ($branchName !== '' ? $branchName : 'this branch') . '? Access and subscriptions for this branch will be removed.', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
                                    <span class="cc-row-open-trigger">
                                        <?php echo modal_anchor(
                                            get_uri('control-center/modal-form-branch'),
                                            'Open',
                                            array('title' => 'Edit Branch', 'data-post-id' => (string) ($branch['id'] ?? ''), 'data-modal-lg' => '1')
                                        ); ?>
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
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'branches',
    'ccTitle' => $ccIsAdmin ? 'Branches' : 'My Branches',
    'ccSubtitle' => $ccIsAdmin
        ? 'All ERP branches across brands — filter, open, and manage from here.'
        : 'Branches under brands you own — add and edit locations for your companies only.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => $ccIsAdmin,
));
?>
<script>
(function () {
    // API-first pilot: load the same Branches page payload via Fetch (visible XHR) for diagnostics.
    // Server-rendered HTML remains the source of truth for this screen.
    var params = new URLSearchParams(window.location.search || '');
    var url = <?php echo json_encode(get_uri('api/v1/control-center/page/branches')); ?> + (params.toString() ? ('?' + params.toString()) : '');
    fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
        .then(function (r) {
            return r.json().then(function (body) {
                window.__ccLastTrace = {
                    route: 'page/branches',
                    status: r.status,
                    requestId: (body && body.meta && body.meta.request_id) || r.headers.get('X-CC-Request-Id') || '',
                    ms: body && body.meta ? body.meta.ms : null,
                    source: body && body.meta ? body.meta.source : null,
                    success: !!(body && body.success),
                    count: body && body.data && body.data.branches ? body.data.branches.length : 0
                };
                if (window.console && console.debug) {
                    console.debug('[CC] branches API', window.__ccLastTrace);
                }
            });
        })
        .catch(function (err) {
            window.__ccLastTrace = { route: 'page/branches', error: String(err) };
        });
})();
</script>
