<?php
$ccIsAdmin = !empty($ccIsAdmin);
$ccCanManage = isset($ccCanManage) ? !empty($ccCanManage) : true;
$brand = isset($brand) && is_array($brand) ? $brand : array();
$activeTab = isset($activeTab) ? $activeTab : 'overview';
$branches = isset($branches) && is_array($branches) ? $branches : array();
$applications = isset($applications) && is_array($applications) ? $applications : array();
$activity = isset($activity) && is_array($activity) ? $activity : array();
$subscriptions = isset($subscriptions) && is_array($subscriptions) ? $subscriptions : array();
$brandUsers = isset($brandUsers) && is_array($brandUsers) ? $brandUsers : array();
$brandNumericId = (string) ($brand['id'] ?? '');
$brandCode = control_center_normalize_brand_id($brand['brand_code'] ?? ($brand['brand_id'] ?? ''));
$brandId = $brandCode !== '' ? $brandCode : $brandNumericId;
$branchFormBrandId = $brandCode !== '' ? $brandCode : $brandNumericId;
$displayName = (string) ($brand['brand_name'] ?? 'Brand');
$selectedBranchId = function_exists('control_center_normalize_branch_pk')
    ? control_center_normalize_branch_pk($_GET['selected_branch'] ?? '')
    : strtoupper(trim((string) ($_GET['selected_branch'] ?? '')));
/* Mandatory first-branch modal: only after brand CREATE (query flag), never after edit/view. */
$requireFirstBranch = isset($_GET['require_first_branch']) && (string) $_GET['require_first_branch'] === '1';
$needsFirstBranch = $ccCanManage && empty($branches) && $requireFirstBranch;

$tabs = $ccIsAdmin
    ? array(
        'overview' => 'Overview',
        'branches' => 'Branches',
        'applications' => 'Applications',
        'users' => 'Users & Roles',
        'access' => 'Access',
        'audit' => 'Audit',
    )
    : array(
        'overview' => 'Overview',
        'branches' => 'Branches',
    );

ob_start();
if ($ccCanManage) {
    echo modal_anchor(
        get_uri('control-center/modal-form-branch'),
        "<i data-feather='git-branch' class='icon-14'></i> Add Branch",
        array(
            'class' => 'cc-btn cc-btn-primary',
            'title' => 'Add Branch',
            'data-post-brand_id' => $branchFormBrandId,
            'data-modal-lg' => '1',
            'id' => 'ccBrandAddBranchBtn',
        )
    );
    echo modal_anchor(
        get_uri('control-center/modal-form-brand'),
        "<i data-feather='edit-2' class='icon-14'></i> Edit Brand",
        array('class' => 'cc-btn', 'title' => 'Edit Brand', 'data-post-id' => $brandNumericId !== '' ? $brandNumericId : $brandId, 'data-modal-lg' => '1')
    );
    $brandDeleteRef = $brandCode !== '' ? $brandCode : ($brandNumericId !== '' ? $brandNumericId : $brandId);
    echo '<button type="button" class="cc-btn cc-link-danger" data-cc-delete="brand"'
        . ' data-brand-id="' . htmlspecialchars($brandDeleteRef, ENT_QUOTES, 'UTF-8') . '"'
        . ' data-title="Delete brand"'
        . ' data-cc-next="' . htmlspecialchars(get_uri('control-center/brands'), ENT_QUOTES, 'UTF-8') . '"'
        . ' data-confirm="' . htmlspecialchars('Delete ' . $displayName . '? Its branches, access, and subscriptions will be removed.', ENT_QUOTES, 'UTF-8') . '">'
        . '<i data-feather="trash-2" class="icon-14"></i> Delete</button>';
}
if ($ccIsAdmin) {
    echo modal_anchor(
        get_uri('control-center/modal-form-owner-transfer'),
        "<i data-feather='repeat' class='icon-14'></i> Transfer",
        array('class' => 'cc-btn', 'title' => 'Transfer ownership', 'data-post-brand_id' => $brandId, 'data-modal-lg' => '1')
    );
    echo modal_anchor(
        get_uri('control-center/modal-form-manage-subscriptions'),
        "<i data-feather='sliders' class='icon-14'></i> Manage",
        array('class' => 'cc-btn', 'title' => 'Manage Subscription', 'data-post-brand_id' => $brandId, 'data-modal-lg' => '1')
    );
}
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-breadcrumb">
    <a href="<?php echo get_uri('control-center'); ?>">Control Center</a>
    <span>/</span>
    <a href="<?php echo get_uri('control-center/brands'); ?>">Brands</a>
    <span>/</span>
    <span><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></span>
</div>

<?php if ($activeTab === 'overview') { ?>
    <div class="cc-panel" style="margin-bottom:16px;">
        <div class="cc-panel-head"><h2>Company details</h2></div>
        <div class="cc-panel-body">
            <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;margin-bottom:14px;">
                <div style="width:72px;height:72px;border-radius:12px;border:1px solid #e2e8f0;background:#f8fafc;overflow:hidden;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <?php
                    $showLogoUrl = function_exists('control_center_brand_logo_url')
                        ? control_center_brand_logo_url((string) ($brand['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($brand) : '')
                        : '';
                    ?>
                    <?php if ($showLogoUrl !== '') { ?>
                        <img src="<?php echo htmlspecialchars($showLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    <?php } else { ?>
                        <span style="font-size:0.72rem;color:#94a3b8;">No logo</span>
                    <?php } ?>
                </div>
                <div>
                    <div style="font-weight:700;font-size:1.05rem;"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></div>
                    <div style="color:var(--cc-muted);font-size:0.86rem;"><?php echo htmlspecialchars((string) ($brand['industry'] ?: ($brand['brand_category'] ?: '—')), ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </div>
            <div class="row" style="row-gap:10px;">
                <div class="col-md-4"><strong>Brand</strong><div><?php echo htmlspecialchars((string) ($brand['brand_name'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>Brand ID</strong><div><?php echo htmlspecialchars((string) (($brand['brand_id'] ?? '') !== '' ? $brand['brand_id'] : ($brand['brand_code'] ?: '—')), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>Legal name</strong><div><?php echo htmlspecialchars((string) ($brand['legal_name'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>Industry</strong><div><?php echo htmlspecialchars((string) ($brand['industry'] ?: ($brand['brand_category'] ?: '—')), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>Email</strong><div><?php echo htmlspecialchars((string) ($brand['email'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>Phone</strong><div><?php echo htmlspecialchars((string) ($brand['phone'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>Website</strong><div><?php echo htmlspecialchars((string) ($brand['website'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>GSTIN / GST Tax</strong><div><?php echo htmlspecialchars((string) ($brand['gstin'] ?: ($brand['tax_id'] ?: '—')), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>PAN</strong><div><?php echo htmlspecialchars((string) ($brand['pan'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>Aadhaar</strong><div><?php echo htmlspecialchars((string) ($brand['aadhaar'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>GST proof</strong><div><?php
                    if (!empty($brand['gst_doc_path'])) {
                        echo '<a href="' . htmlspecialchars(control_center_public_url($brand['gst_doc_path']), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">View</a>';
                    } else { echo '—'; }
                ?></div></div>
                <div class="col-md-4"><strong>Address</strong><div><?php echo htmlspecialchars((string) ($brand['address_line1'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></div></div>
                <div class="col-md-4"><strong>City / State</strong><div><?php
                    $cs = array_filter(array($brand['city'] ?? '', $brand['state'] ?? ''));
                    echo htmlspecialchars($cs ? implode(' / ', $cs) : '—', ENT_QUOTES, 'UTF-8');
                ?></div></div>
                <div class="col-md-4"><strong>PIN / Country</strong><div><?php
                    $pc = array_filter(array($brand['pincode'] ?? '', $brand['country'] ?? ''));
                    echo htmlspecialchars($pc ? implode(' / ', $pc) : '—', ENT_QUOTES, 'UTF-8');
                ?></div></div>
            </div>
        </div>
    </div>
<?php } ?>

<div class="cc-kpi-strip cols-auto">
    <div class="cc-kpi-card tone-sky">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="git-branch"></i></span><span class="cc-kpi-label">Branches</span></div>
        <div class="cc-kpi-value"><?php echo (int) ($brand['branch_count'] ?? 0); ?></div>
        <div class="cc-kpi-meta">ID <?php echo htmlspecialchars((string) (($brand['brand_id'] ?? '') !== '' ? $brand['brand_id'] : ($brand['brand_code'] ?: '—')), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <?php if ($ccIsAdmin) { ?>
    <div class="cc-kpi-card tone-emerald">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="layers"></i></span><span class="cc-kpi-label">Applications</span></div>
        <div class="cc-kpi-value"><?php echo (int) ($brand['app_count'] ?? 0); ?></div>
        <div class="cc-kpi-meta">linked modules</div>
    </div>
    <div class="cc-kpi-card tone-violet">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="users"></i></span><span class="cc-kpi-label">Users</span></div>
        <div class="cc-kpi-value"><?php echo (int) ($brand['user_count'] ?? 0); ?></div>
        <div class="cc-kpi-meta">in brand</div>
    </div>
    <div class="cc-kpi-card tone-amber">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="package"></i></span><span class="cc-kpi-label">Subscriptions</span></div>
        <div class="cc-kpi-value"><?php echo count($subscriptions); ?></div>
        <div class="cc-kpi-meta"><span class="<?php echo control_center_status_chip_class($brand['status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($brand['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></div>
    </div>
    <?php } else { ?>
    <div class="cc-kpi-card tone-amber">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="info"></i></span><span class="cc-kpi-label">Status</span></div>
        <div class="cc-kpi-value" style="font-size:1.1rem;"><?php echo htmlspecialchars(ucfirst((string) ($brand['status'] ?? '—')), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="cc-kpi-meta">you own this brand</div>
    </div>
    <?php } ?>
</div>

<div class="cc-tabs">
    <?php foreach ($tabs as $key => $label) { ?>
        <a class="cc-tab <?php echo $activeTab === $key ? 'active' : ''; ?>"
           href="<?php echo get_uri('control-center/brand/' . $brandId . '?tab=' . $key); ?>">
            <?php echo $label; ?>
        </a>
    <?php } ?>
</div>

<?php if ($activeTab === 'overview') { ?>
    <?php if ($ccIsAdmin) { ?>
    <div class="cc-grid-2">
        <div class="cc-panel">
            <div class="cc-panel-head"><h2>Subscriptions</h2>
                <?php
                echo modal_anchor(
                    get_uri('control-center/modal-form-manage-subscriptions'),
                    'Manage',
                    array(
                        'class' => 'cc-link',
                        'title' => 'Manage Subscription',
                        'data-post-brand_id' => $brandId,
                        'data-modal-lg' => '1',
                    )
                );
                ?>
            </div>
            <div class="table-responsive">
                <table class="cc-table">
                    <thead><tr><th>Brand ID</th><th>Plan</th><th>Status</th><th>Expires</th><th>Updated</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($subscriptions, 0, 8) as $sub) {
                        $planCode = function_exists('control_center_resolve_plan_code')
                            ? control_center_resolve_plan_code($sub)
                            : strtolower((string) ($sub['plan_code'] ?? ''));
                        $planLabel = function_exists('control_center_plan_label')
                            ? control_center_plan_label($planCode, $sub['subscription_status'] ?? '')
                            : ($planCode !== '' ? ucfirst($planCode) : '—');
                        $updated = !empty($sub['updated_at']) ? date('d M Y', strtotime($sub['updated_at'])) : '—';
                        $expires = !empty($sub['expires_at']) ? date('d M Y', strtotime($sub['expires_at'])) : '—';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) ($sub['brand_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <span class="cc-plan-chip plan-<?php echo htmlspecialchars($planCode, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($planLabel, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td><span class="<?php echo control_center_status_chip_class($sub['subscription_status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($sub['subscription_status'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><?php echo htmlspecialchars($expires, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($updated, ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php } ?>
                    <?php if (empty($subscriptions)) { ?><tr><td colspan="5" class="cc-empty">No subscriptions.</td></tr><?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="cc-panel">
            <div class="cc-panel-head"><h2>Recent brand activity</h2></div>
            <div class="cc-panel-body">
                <?php if (empty($activity)) { ?>
                    <div class="cc-empty" style="padding:12px;">No audit events for this brand.</div>
                <?php } else { ?>
                    <div class="cc-feed">
                        <?php foreach ($activity as $row) { ?>
                            <div class="cc-feed-item">
                                <div class="cc-feed-dot"></div>
                                <div>
                                    <div class="cc-feed-title"><?php echo htmlspecialchars((string) $row['action_key'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="cc-feed-meta"><?php echo htmlspecialchars((string) (($row['module_key'] ?? '') !== '' ? $row['module_key'] : 'erp'), ENT_QUOTES, 'UTF-8'); ?></div>
                                </div>
                                <div class="cc-feed-time"><?php echo !empty($row['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8') : ''; ?></div>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
    <?php } else { ?>
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Branch locations</h2>
            <a class="cc-link" href="<?php echo get_uri('control-center/brand/' . $brandId . '?tab=branches'); ?>">View all</a>
        </div>
        <?php if (empty($branches)) { ?>
            <div class="cc-empty">No branches yet — create the first branch to continue.</div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="cc-table">
                    <thead><tr><th>Branch</th><th>Branch code</th><th>City</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($branches, 0, 8) as $branch) { ?>
                        <tr>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) $branch['branch_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) (($branch['id'] ?? '') !== '' ? $branch['id'] : '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><code class="cc-brand-id-chip"><?php echo htmlspecialchars((string) (($branch['branch_code'] ?? '') !== '' ? $branch['branch_code'] : '—'), ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><?php echo htmlspecialchars((string) ($branch['city'] ?: '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="<?php echo control_center_status_chip_class($branch['status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($branch['status'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <?php } ?>

<?php } elseif ($activeTab === 'branches') { ?>
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Branches</h2>
            <?php
            if ($ccCanManage) {
                echo modal_anchor(
                    get_uri('control-center/modal-form-branch'),
                    "<i data-feather='plus' class='icon-14'></i> Add Branch",
                    array('class' => 'cc-btn cc-btn-sm', 'title' => 'Add Branch', 'data-post-brand_id' => $branchFormBrandId, 'data-modal-lg' => '1')
                );
            }
            ?>
        </div>
        <?php if (empty($branches)) { ?>
            <div class="cc-empty">No branches yet — create the first branch to continue.</div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="cc-table">
                    <thead>
                        <tr>
                            <th>Branch</th><th>Branch code</th><th>Location</th><th>Head Office</th><th>Apps</th><th>Users</th><th>Status</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($branches as $branch) {
                        $locationParts = array_filter(array($branch['city'] ?? '', $branch['state'] ?? '', $branch['country'] ?? ''));
                        $rowBranchId = strtoupper(trim((string) ($branch['id'] ?? '')));
                        $rowSelected = ($selectedBranchId !== '' && $rowBranchId === $selectedBranchId);
                        ?>
                        <tr class="<?php echo $rowSelected ? 'is-selected' : ''; ?>" data-branch-id="<?php echo htmlspecialchars($rowBranchId, ENT_QUOTES, 'UTF-8'); ?>">
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars((string) $branch['branch_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo htmlspecialchars((string) (($branch['id'] ?? '') !== '' ? $branch['id'] : '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td><code class="cc-brand-id-chip"><?php echo htmlspecialchars((string) (($branch['branch_code'] ?? '') !== '' ? $branch['branch_code'] : '—'), ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><?php echo htmlspecialchars($locationParts ? implode(', ', $locationParts) : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo !empty($branch['is_head_office']) ? 'Yes' : 'No'; ?></td>
                            <td><?php echo (int) ($branch['app_count'] ?? 0); ?></td>
                            <td><?php echo (int) ($branch['user_count'] ?? 0); ?></td>
                            <td><span class="<?php echo control_center_status_chip_class($branch['status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($branch['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><?php
                            if ($ccCanManage) {
                                echo modal_anchor(
                                    get_uri('control-center/modal-form-branch'),
                                    'Edit',
                                    array('class' => 'cc-link', 'title' => 'Edit Branch', 'data-post-id' => (string) ($branch['id'] ?? ''), 'data-modal-lg' => '1')
                                );
                                $branchDeleteName = trim((string) ($branch['branch_name'] ?? ''));
                                echo ' <button type="button" class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger" data-cc-delete="branch"'
                                    . ' data-branch-id="' . htmlspecialchars((string) ($branch['id'] ?? ''), ENT_QUOTES, 'UTF-8') . '"'
                                    . ' data-title="Delete branch"'
                                    . ' data-confirm="' . htmlspecialchars('Delete ' . ($branchDeleteName !== '' ? $branchDeleteName : 'this branch') . '? Access and subscriptions for this branch will be removed.', ENT_QUOTES, 'UTF-8') . '">Delete</button>';
                            }
                            ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>

<?php } elseif ($activeTab === 'applications') { ?>
    <p class="cc-muted-note" style="margin:0 0 14px;">
        These applications come from user access for this brand. The brand subscription plan is edited with Plan.
    </p>
    <div class="cc-app-grid">
        <?php foreach ($applications as $app) {
            $sub = strtolower((string) ($app['subscription_status'] ?? ''));
            $isActive = $sub === 'active';
            $statusLabel = $isActive ? 'Active' : (($app['catalogue_status'] ?? '') === 'coming_soon' ? 'Coming Soon' : 'Inactive');
            $moduleKey = (string) ($app['module_key'] ?? '');
            ?>
            <div class="cc-app-card">
                <div style="display:flex; justify-content:space-between; gap:8px; align-items:flex-start;">
                    <h3><?php echo htmlspecialchars((string) $app['module_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <span class="<?php echo control_center_status_chip_class($isActive ? 'active' : $statusLabel); ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cc-app-meta">
                    <span><?php echo (int) ($app['permission_count'] ?? 0); ?> Permissions</span>
                    <span><?php echo (int) ($app['branch_count'] ?? 0); ?> Branches</span>
                    <span><?php echo (int) ($app['user_count'] ?? 0); ?> Users</span>
                </div>
                <div class="cc-toolbar">
                    <a class="cc-btn cc-btn-sm" href="<?php echo get_uri('control-center/brand/' . rawurlencode($brandId) . '/app/' . rawurlencode($moduleKey)); ?>">Manage Access</a>
                    <?php
                    echo modal_anchor(
                        get_uri('control-center/modal-form-manage-subscriptions'),
                        'Plan',
                        array(
                            'class' => 'cc-btn cc-btn-sm',
                            'title' => 'Manage Subscription',
                            'data-post-brand_id' => $brandId,
                            'data-modal-lg' => '1',
                        )
                    );
                    ?>
                </div>
            </div>
        <?php } ?>
    </div>
<?php } elseif ($activeTab === 'users') { ?>
    <div class="cc-panel">
        <div class="cc-panel-head">
            <h2>Users &amp; Roles</h2>
            <div class="cc-toolbar">
                <span class="cc-kpi-meta"><?php echo count($brandUsers); ?> people from user module access</span>
                <?php
                if ($ccIsAdmin) {
                    echo modal_anchor(
                        get_uri('control-center/modal-form-user-role'),
                        "<i data-feather='plus' class='icon-14'></i> Add user access",
                        array(
                            'class' => 'cc-btn cc-btn-sm cc-btn-primary',
                            'title' => 'Add user access',
                            'data-post-mode' => 'add',
                            'data-post-brand_id' => $brandId,
                            'data-modal-lg' => '1',
                        )
                    );
                }
                ?>
            </div>
        </div>
        <?php if (empty($brandUsers)) { ?>
            <div class="cc-empty">No users have module access for this brand yet.</div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="cc-table">
                    <thead>
                        <tr>
                            <th>Grid ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Modules</th>
                            <th>Branch</th>
                            <th>Level</th>
                            <th class="cc-col-status">Access</th>
                            <th class="cc-col-status">User</th>
                            <th class="cc-col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($brandUsers as $person) {
                        $userName = function_exists('control_center_user_display_label')
                            ? control_center_user_display_label(array(
                                'display_name' => $person['user_name'] ?? '',
                                'email' => $person['user_email'] ?? '',
                                'grid_id' => $person['grid_id'] ?? '',
                            ), (int) ($person['user_id'] ?? 0))
                            : trim((string) ($person['user_name'] ?? ''));
                        $personGrid = trim((string) ($person['grid_id'] ?? ''));
                        $modules = isset($person['modules']) && is_array($person['modules']) ? $person['modules'] : array();
                        $branches = isset($person['branches']) && is_array($person['branches']) ? $person['branches'] : array();
                        $levels = isset($person['levels']) && is_array($person['levels']) ? $person['levels'] : array();
                        $accessState = strtolower((string) ($person['access_status'] ?? 'inactive'));
                        $userState = strtolower(trim((string) ($person['user_status'] ?? 'inactive')));
                        if ($userState === '') {
                            $userState = 'inactive';
                        }
                        $modulePreview = array_slice($modules, 0, 3);
                        $moduleExtra = max(0, count($modules) - count($modulePreview));
                        $branchLabel = $branches ? implode(', ', array_slice($branches, 0, 2)) : '—';
                        if (count($branches) > 2) {
                            $branchLabel .= ' +' . (count($branches) - 2);
                        }
                        $levelLabel = $levels ? implode(', ', $levels) : '—';
                        $grantBrandId = (string) (($person['brand_id'] ?? '') !== '' ? $person['brand_id'] : $brandId);
                        ?>
                        <tr>
                            <td style="font-family:monospace;"><?php echo htmlspecialchars($personGrid !== '' ? $personGrid : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <div class="cc-brand-cell">
                                    <strong><?php echo htmlspecialchars($userName !== '' ? $userName : '—', ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <span><?php echo (int) ($person['active_count'] ?? 0); ?> active · <?php echo (int) ($person['grant_count'] ?? 0); ?> grants</span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars((string) (($person['user_email'] ?? '') !== '' ? $person['user_email'] : '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php if (!$modules) { ?>
                                    —
                                <?php } else { ?>
                                    <div class="cc-chip-list">
                                        <?php foreach ($modulePreview as $moduleName) { ?>
                                            <span class="cc-brand-dossier-chip"><?php echo htmlspecialchars((string) $moduleName, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php } ?>
                                        <?php if ($moduleExtra > 0) { ?>
                                            <span class="cc-brand-dossier-chip">+<?php echo (int) $moduleExtra; ?></span>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </td>
                            <td><?php echo htmlspecialchars($branchLabel, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($levelLabel, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="cc-col-status"><span class="<?php echo control_center_status_chip_class($accessState); ?>"><?php echo htmlspecialchars(ucfirst($accessState), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-status"><span class="<?php echo control_center_status_chip_class($userState); ?>"><?php echo htmlspecialchars(ucfirst($userState), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-actions">
                                <div class="cc-action-row">
                                    <?php echo modal_anchor(
                                        get_uri('control-center/modal-form-user-role'),
                                        'Edit',
                                        array(
                                            'class' => 'cc-btn cc-btn-ghost cc-btn-sm',
                                            'title' => 'Edit access',
                                            'data-post-grid_id' => $personGrid,
                                            'data-post-brand_id' => $grantBrandId,
                                            'data-modal-lg' => '1',
                                        )
                                    ); ?>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>

<?php } elseif ($activeTab === 'access') { ?>
    <div class="cc-panel">
        <div class="cc-panel-body">
            <h2 style="margin:0 0 6px; font-size:0.95rem;">Access</h2>
            <p style="margin:0 0 12px; color:var(--cc-muted); font-size:0.86rem;">
                Brand and branch module scopes are managed on the Access page.
            </p>
            <a class="cc-btn cc-btn-primary cc-btn-sm" href="<?php echo get_uri('control-center/access?brand_id=' . rawurlencode($brandId)); ?>">Open Access</a>
        </div>
    </div>

<?php } elseif ($activeTab === 'audit') { ?>
    <div class="cc-panel">
        <div class="cc-panel-head"><h2>Brand audit</h2></div>
        <div class="cc-panel-body">
            <?php if (empty($activity)) { ?>
                <div class="cc-empty">No audit events for this brand.</div>
            <?php } else { ?>
                <div class="cc-feed">
                    <?php foreach ($activity as $row) { ?>
                        <div class="cc-feed-item">
                            <div class="cc-feed-dot"></div>
                            <div>
                                <div class="cc-feed-title"><?php echo htmlspecialchars((string) $row['action_key'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="cc-feed-meta"><?php echo htmlspecialchars((string) (($row['module_key'] ?? '') !== '' ? $row['module_key'] : 'erp'), ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <div class="cc-feed-time"><?php echo !empty($row['created_at']) ? htmlspecialchars(date('d M H:i', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8') : ''; ?></div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>

<?php } else { ?>
    <div class="cc-panel">
        <div class="cc-panel-body">
            <h2 style="margin:0 0 6px; font-size:0.95rem;"><?php echo htmlspecialchars($tabs[$activeTab] ?? 'Section', ENT_QUOTES, 'UTF-8'); ?></h2>
            <p style="margin:0; color:var(--cc-muted); font-size:0.86rem;">
                This section is not available.
            </p>
        </div>
    </div>
<?php } ?>
<?php
if ($needsFirstBranch) { ?>
<script>
(function () {
    function openMandatoryBranch() {
        if (!window.CCMandatoryBranch) { return; }
        window.CCMandatoryBranch.start({
            brandId: <?php echo json_encode($branchFormBrandId); ?>,
            formUrl: <?php echo json_encode(get_uri('control-center/modal-form-branch')); ?>,
            redirectAfter: <?php echo json_encode(get_uri('control-center/brand/' . rawurlencode($brandId) . '?tab=branches')); ?>
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { setTimeout(openMandatoryBranch, 120); });
    } else {
        setTimeout(openMandatoryBranch, 120);
    }
})();
</script>
<?php }
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'brands',
    'ccTitle' => $displayName,
    'ccSubtitle' => $ccIsAdmin
        ? 'Brand operations, subscriptions, branches and access control.'
        : 'Your brand details and branches — edit info and manage locations you own.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => $ccIsAdmin,
));
