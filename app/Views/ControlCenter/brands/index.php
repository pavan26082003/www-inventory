<?php
$ccIsAdmin = !empty($ccIsAdmin);
$ccUserId = isset($ccUserId) ? (int) $ccUserId : 0;
$ccLoginUser = (object) array('id' => $ccUserId);
$brands = isset($brands) && is_array($brands) ? $brands : array();
$brandStats = isset($brandStats) && is_array($brandStats) ? $brandStats : array();
$search = isset($search) ? (string) $search : '';
$status = isset($status) ? (string) $status : '';

$totalBrands = (int) ($brandStats['total'] ?? count($brands));
$activeBrands = (int) ($brandStats['active'] ?? 0);
$inactiveBrands = (int) ($brandStats['inactive'] ?? 0);
$suspendedBrands = (int) ($brandStats['suspended'] ?? 0);
$branchTotal = (int) ($brandStats['branches'] ?? 0);
$baseBrands = get_uri('control-center/brands');

$kpiCards = array(
    array('label' => 'Brands', 'value' => $totalBrands, 'icon' => 'briefcase', 'tone' => 'amber', 'meta' => 'total clients', 'href' => $baseBrands),
    array('label' => 'Active', 'value' => $activeBrands, 'icon' => 'check-circle', 'tone' => 'emerald', 'meta' => 'live brands', 'href' => $baseBrands . '?status=active'),
    array('label' => 'Inactive', 'value' => $inactiveBrands, 'icon' => 'minus-circle', 'tone' => 'indigo', 'meta' => 'not live', 'href' => $baseBrands . '?status=inactive'),
    array('label' => 'Suspended', 'value' => $suspendedBrands, 'icon' => 'pause-circle', 'tone' => 'rose', 'meta' => 'locked', 'href' => $baseBrands . '?status=suspended'),
    array('label' => 'Branches', 'value' => $branchTotal, 'icon' => 'git-branch', 'tone' => 'sky', 'meta' => 'locations', 'href' => get_uri('control-center/branches')),
);

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-brand'),
    "<i data-feather='plus' class='icon-14'></i> Create Brand",
    array('class' => 'cc-btn cc-btn-primary', 'title' => 'Add Brand', 'data-modal-lg' => '1')
);
echo modal_anchor(
    get_uri('control-center/modal-form-branch'),
    "<i data-feather='git-branch' class='icon-14'></i> Add Branch",
    array('class' => 'cc-btn', 'title' => 'Add Branch', 'data-modal-lg' => '1')
);
echo '<a class="cc-btn" href="' . get_uri('control-center/branches') . '"><i data-feather="git-branch" class="icon-14"></i> Branches</a>';
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-kpi-strip cols-5">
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
        <h2>Brand directory</h2>
    </div>
    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/brands'); ?>" class="cc-filter-bar cc-filter-bar-compact">
            <div class="cc-filter-row">
                <select name="status" class="cc-select" aria-label="Status">
                    <option value="">All statuses</option>
                    <?php foreach (array('active', 'inactive', 'suspended') as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php } ?>
                </select>
                <input class="cc-search cc-search-wide" type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Brand name or code…" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/brands'); ?>">Reset</a>
            </div>
        </form>
    </div>
    <?php if (empty($brands)) { ?>
        <div class="cc-empty">No brands match these filters.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th class="cc-col-logo">Logo</th>
                        <th>Name</th>
                        <th>Brand ID</th>
                        <th>Owner</th>
                        <th>Subscription</th>
                        <th class="cc-col-num">Branches</th>
                        <th class="cc-col-num">Apps</th>
                        <th class="cc-col-num">Users</th>
                        <th class="cc-col-status">Status</th>
                        <th class="cc-col-date">Updated</th>
                        <th class="cc-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($brands as $brand) {
                        $updated = !empty($brand['updated_at']) ? $brand['updated_at'] : ($brand['created_at'] ?? '');
                        $displayName = function_exists('control_center_clean_label')
                            ? control_center_clean_label($brand['brand_name'] ?? '')
                            : (string) ($brand['brand_name'] ?? '');
                        $brandCode = trim((string) ($brand['brand_id'] ?? ($brand['brand_code'] ?? '')));
                        $logoUrl = function_exists('control_center_brand_logo_url')
                            ? control_center_brand_logo_url((string) ($brand['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($brand) : '')
                            : '';
                        $initial = strtoupper(substr(preg_replace('/\s+/', '', $displayName !== '' ? $displayName : 'B'), 0, 1));
                        if ($initial === '') {
                            $initial = 'B';
                        }
                        $ownerId = 0;
                        if (function_exists('control_center_brand_owner_id')) {
                            $ownerId = (int) control_center_brand_owner_id($brand);
                        }
                        if ($ownerId <= 0) {
                            $ownerId = function_exists('control_center_brand_owner_id')
                                ? (int) control_center_brand_owner_id($brand)
                                : (int) ($brand['owner_user_id'] ?? 0);
                        }
                        if ($ownerId <= 0) {
                            $ownerId = (int) control_center_user_id_for_grid((string) ($brand['grid_id'] ?? ''));
                        }
                        if ($ownerId <= 0) {
                            $ownerId = function_exists('control_center_user_id_for_grid')
                                ? (int) control_center_user_id_for_grid($brand['created_by_grid_id'] ?? '')
                                : 0;
                        }
                        $planCode = strtolower(trim((string) ($brand['top_plan'] ?? '')));
                        $planLabel = trim((string) ($brand['plan_label'] ?? ''));
                        if ($planLabel === '') {
                            $planLabel = $planCode !== '' && function_exists('control_center_plan_label')
                                ? control_center_plan_label($planCode)
                                : '—';
                        }
                        $canManageBrand = $ccIsAdmin || (
                            function_exists('control_center_can_manage_brand')
                                ? control_center_can_manage_brand($brand, $ccLoginUser)
                                : false
                        );
                        ?>
                        <tr class="cc-brand-open-row cc-row-open" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Open ' . ($displayName !== '' ? $displayName : 'brand'), ENT_QUOTES, 'UTF-8'); ?>">
                            <td>
                                <div class="cc-brand-avatar" title="<?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php if ($logoUrl !== '') { ?>
                                        <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                    <?php } else { ?>
                                        <span><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php } ?>
                                </div>
                            </td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></strong>
                                </div>
                            </td>
                            <td>
                                <code class="cc-brand-id-chip"><?php echo htmlspecialchars($brandCode !== '' ? $brandCode : '—', ENT_QUOTES, 'UTF-8'); ?></code>
                            </td>
                            <td>
                                <?php if ($ownerId > 0) { ?>
                                    <code class="cc-brand-id-chip"><?php echo htmlspecialchars((string) (control_center_grid_id_for_user($ownerId) ?: '—'), ENT_QUOTES, 'UTF-8'); ?></code>
                                <?php } else { ?>
                                    <span class="cc-muted">—</span>
                                <?php } ?>
                            </td>
                            <td>
                                <?php if ($planLabel !== '—') { ?>
                                    <span class="cc-plan-chip plan-<?php echo htmlspecialchars($planCode !== '' ? $planCode : 'basic', ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($planLabel, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php } else { ?>
                                    <span class="cc-muted">No plan</span>
                                <?php } ?>
                            </td>
                            <td class="cc-col-num"><?php echo (int) ($brand['branch_count'] ?? 0); ?></td>
                            <td class="cc-col-num"><?php echo (int) ($brand['app_count'] ?? 0); ?></td>
                            <td class="cc-col-num"><?php echo (int) ($brand['user_count'] ?? 0); ?></td>
                            <td class="cc-col-status"><span class="<?php echo control_center_status_chip_class($brand['status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($brand['status'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-date"><?php echo $updated ? htmlspecialchars(date('d M Y', strtotime($updated)), ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                            <td class="cc-col-actions">
                                <div class="cc-action-row">
                                    <?php if ($canManageBrand) {
                                        echo modal_anchor(
                                            get_uri('control-center/modal-form-brand'),
                                            'Edit',
                                            array('class' => 'cc-btn cc-btn-ghost cc-btn-sm', 'title' => 'Edit Brand', 'data-post-id' => (string) $brand['id'], 'data-modal-lg' => '1')
                                        );
                                        ?>
                                    <button type="button"
                                        class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger"
                                        data-cc-delete="brand"
                                        data-brand-id="<?php echo htmlspecialchars($brandCode !== '' ? $brandCode : (string) $brand['id'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-title="Delete brand"
                                        data-cc-next="<?php echo htmlspecialchars(get_uri('control-center/brands'), ENT_QUOTES, 'UTF-8'); ?>"
                                        data-confirm="<?php echo htmlspecialchars('Delete ' . ($displayName !== '' ? $displayName : 'this brand') . '? Its branches, access, and subscriptions will be removed.', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
                                    <?php } else { ?>
                                        <span class="cc-muted" style="font-size:0.78rem;">View only</span>
                                    <?php } ?>
                                    <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/brand/' . rawurlencode((string) $brand['id']) . '?tab=branches'); ?>">Branches</a>
                                    <?php if ($ccIsAdmin) { ?>
                                        <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/subscriptions?brand_id=' . rawurlencode((string) $brand['id'])); ?>">Plans</a>
                                    <?php } ?>
                                    <span class="cc-brand-open-trigger cc-row-open-trigger">
                                        <?php echo modal_anchor(
                                            get_uri('control-center/modal-form-brand-detail'),
                                            'Details',
                                            array('title' => $displayName !== '' ? $displayName : 'Brand', 'data-post-id' => (string) $brand['id'], 'data-modal-lg' => '1')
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
    'ccActiveNav' => 'brands',
    'ccTitle' => $ccIsAdmin ? 'Brands' : 'My Brands',
    'ccSubtitle' => $ccIsAdmin
        ? 'Manage all client brands, ownership, and application coverage across your workspace.'
        : 'Your brands and granted brands — create to onboard, edit only what you own, view the rest.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => $ccIsAdmin,
));
