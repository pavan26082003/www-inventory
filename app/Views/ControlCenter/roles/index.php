<?php
$rows = isset($rows) && is_array($rows) ? $rows : array();
$stats = isset($stats) && is_array($stats) ? $stats : array();
$filters = isset($filters) && is_array($filters) ? $filters : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$brandId = (string) ($filters['brand_id'] ?? '');
$status = (string) ($filters['status'] ?? '');
$search = (string) ($filters['q'] ?? '');

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-user-role'),
    "<i data-feather='plus' class='icon-14'></i> Add user access",
    array(
        'class' => 'cc-btn cc-btn-primary',
        'title' => 'Add user access',
        'data-post-mode' => 'add',
        'data-modal-lg' => '1',
    )
);
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<?php $baseRoles = get_uri('control-center/roles'); ?>
<div class="cc-kpi-strip cols-auto">
    <a class="cc-kpi-card tone-violet" href="<?php echo $baseRoles; ?>">
        <div class="cc-kpi-card-top">
            <span class="cc-kpi-icon"><i data-feather="shield"></i></span>
            <span class="cc-kpi-label">Grants</span>
        </div>
        <div class="cc-kpi-value"><?php echo (int) ($stats['total'] ?? 0); ?></div>
        <div class="cc-kpi-meta">user and application</div>
    </a>
    <a class="cc-kpi-card tone-emerald" href="<?php echo $baseRoles; ?>?status=active">
        <div class="cc-kpi-card-top">
            <span class="cc-kpi-icon"><i data-feather="check-circle"></i></span>
            <span class="cc-kpi-label">Can open</span>
        </div>
        <div class="cc-kpi-value"><?php echo (int) ($stats['active'] ?? 0); ?></div>
        <div class="cc-kpi-meta">active applications</div>
    </a>
    <a class="cc-kpi-card tone-sky" href="<?php echo $baseRoles; ?>">
        <div class="cc-kpi-card-top">
            <span class="cc-kpi-icon"><i data-feather="users"></i></span>
            <span class="cc-kpi-label">People</span>
        </div>
        <div class="cc-kpi-value"><?php echo (int) ($stats['users'] ?? 0); ?></div>
        <div class="cc-kpi-meta"><?php echo (int) ($stats['brands'] ?? 0); ?> brands</div>
    </a>
</div>

<div class="cc-panel">
    <div class="cc-panel-head"><h2>Application access</h2><span class="cc-kpi-meta"><?php echo count($rows); ?> records</span></div>
    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/roles'); ?>" class="cc-filter-bar">
            <div class="cc-filter-row">
                <select name="brand_id" class="cc-select" aria-label="Company">
                    <option value="">All companies</option>
                    <?php foreach ($brands as $brand) {
                        $name = function_exists('control_center_clean_label')
                            ? control_center_clean_label($brand['brand_name'] ?? '')
                            : (string) ($brand['brand_name'] ?? '');
                        ?>
                        <option value="<?php echo htmlspecialchars((string) $brand['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (string) $brand['id'] === $brandId ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <select name="status" class="cc-select" aria-label="Status">
                    <option value="">All statuses</option>
                    <?php foreach (array('active', 'inactive', 'suspended', 'removed') as $item) { ?>
                        <option value="<?php echo $item; ?>" <?php echo $status === $item ? 'selected' : ''; ?>><?php echo ucfirst($item); ?></option>
                    <?php } ?>
                </select>
                <input class="cc-search cc-filter-search cc-search-wide" type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Name, email, ID, company, branch, or application" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/roles'); ?>">Reset</a>
            </div>
        </form>
    </div>
    <?php if (!$rows) { ?>
        <div class="cc-empty"><?php echo ($search !== '' || $brandId !== '' || $status !== '') ? 'No access records match this search.' : 'No application access is recorded in ERP yet.'; ?></div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th>Grid ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Company</th>
                        <th>Branch</th>
                        <th>Module</th>
                        <th>Level</th>
                        <th class="cc-col-status">Access</th>
                        <th class="cc-col-status">User</th>
                        <th class="cc-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row) {
                    $userName = function_exists('control_center_user_display_label')
                        ? control_center_user_display_label(array(
                            'display_name' => $row['user_name'] ?? '',
                            'email' => $row['user_email'] ?? '',
                            'grid_id' => $row['grid_id'] ?? '',
                        ), (int) ($row['user_id'] ?? 0))
                        : trim((string) ($row['user_name'] ?? ''));
                    $rowGrid = trim((string) ($row['grid_id'] ?? ''));
                    $brandName = function_exists('control_center_clean_label')
                        ? control_center_clean_label($row['brand_name'] ?? '')
                        : (string) ($row['brand_name'] ?? '');
                    $moduleName = trim((string) ($row['module_name'] ?? ''));
                    if ($moduleName === '') {
                        $moduleName = (string) ($row['module_key'] ?? '');
                    }
                    $branchName = trim((string) ($row['branch_name'] ?? ''));
                    $branchIdVal = trim((string) ($row['branch_id'] ?? ''));
                    if (function_exists('control_center_branch_ids_label')) {
                        $branchLabel = control_center_branch_ids_label($branchIdVal);
                        $decoded = function_exists('control_center_decode_branch_ids')
                            ? control_center_decode_branch_ids($branchIdVal)
                            : array();
                        if (count($decoded) === 1 && $branchName !== '' && strcasecmp($branchName, $decoded[0]) !== 0) {
                            $branchLabel = $branchName . ' · ' . $decoded[0];
                        }
                    } else {
                        $branchLabel = $branchIdVal !== '' ? $branchIdVal : 'No branches';
                    }
                    $accessState = strtolower((string) ($row['access_status'] ?? 'inactive'));
                    $userState = strtolower(trim((string) ($row['user_status'] ?? 'inactive')));
                    if ($userState === '') {
                        $userState = 'inactive';
                    }
                    $level = strtolower((string) ($row['access_level'] ?? ''));
                    ?>
                    <tr class="cc-row-open" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Edit access for ' . ($userName !== '' ? $userName : 'user'), ENT_QUOTES, 'UTF-8'); ?>">
                        <td style="font-family:monospace;"><?php echo htmlspecialchars($rowGrid !== '' ? $rowGrid : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($userName !== '' ? $userName : '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars((string) (($row['user_email'] ?? '') !== '' ? $row['user_email'] : '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <div class="cc-brand-cell">
                                <strong><?php echo htmlspecialchars($brandName !== '' ? $brandName : '—', ENT_QUOTES, 'UTF-8'); ?></strong>
                                <?php if (!empty($row['brand_code'])) { ?>
                                    <span><?php echo htmlspecialchars((string) $row['brand_code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php } ?>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($branchLabel, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><span class="<?php echo control_center_status_chip_class($accessState); ?>"><?php echo htmlspecialchars($moduleName, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><?php echo htmlspecialchars($level !== '' ? ucfirst($level) : '—', ENT_QUOTES, 'UTF-8'); ?></td>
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
                                        'data-post-grid_id' => $rowGrid,
                                        'data-post-brand_id' => (string) $row['brand_id'],
                                        'data-modal-lg' => '1',
                                    )
                                ); ?>
                                <?php if ((int) ($row['id'] ?? 0) > 0) { ?>
                                <button type="button"
                                    class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger"
                                    data-cc-delete="access"
                                    data-id="<?php echo (int) $row['id']; ?>"
                                    data-title="Delete access"
                                    data-confirm="<?php echo htmlspecialchars('Delete access for ' . ($userName !== '' ? $userName : 'this user') . ' · ' . ($moduleName !== '' ? $moduleName : 'this module') . '?', ENT_QUOTES, 'UTF-8'); ?>">
                                    Delete
                                </button>
                                <?php } ?>
                                <span class="cc-row-open-trigger">
                                    <?php echo modal_anchor(
                                        get_uri('control-center/modal-form-user-role'),
                                        'Open',
                                        array(
                                            'title' => 'Edit access',
                                            'data-post-grid_id' => $rowGrid,
                                            'data-post-brand_id' => (string) $row['brand_id'],
                                            'data-modal-lg' => '1',
                                        )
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
    'ccActiveNav' => 'roles',
    'ccTitle' => 'User access',
    'ccSubtitle' => 'Every application grant from ERP, with brand, branch, level, and status.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
