<?php
$modules = isset($modules) && is_array($modules) ? $modules : array();
$search = isset($search) ? (string) $search : '';
$status = isset($status) ? (string) $status : '';
$moduleStats = isset($moduleStats) && is_array($moduleStats) ? $moduleStats : array();
$baseModules = get_uri('control-center/modules');
$statuses = array(
    '' => 'All statuses',
    'active' => 'Active',
    'coming_soon' => 'Coming soon',
    'inactive' => 'Inactive',
    'archived' => 'Archived',
);
$kpiCards = array(
    array('label' => 'Modules', 'value' => (int) ($moduleStats['total'] ?? count($modules)), 'icon' => 'grid', 'tone' => 'sky', 'meta' => 'in the catalogue', 'href' => $baseModules),
    array('label' => 'Active', 'value' => (int) ($moduleStats['active'] ?? 0), 'icon' => 'check-circle', 'tone' => 'emerald', 'meta' => 'available to subscribe', 'href' => $baseModules . '?status=active'),
    array('label' => 'Coming soon', 'value' => (int) ($moduleStats['coming_soon'] ?? 0), 'icon' => 'clock', 'tone' => 'violet', 'meta' => 'not yet live', 'href' => $baseModules . '?status=coming_soon'),
    array('label' => 'Off catalogue', 'value' => (int) ($moduleStats['inactive'] ?? 0), 'icon' => 'minus-circle', 'tone' => 'indigo', 'meta' => 'inactive or archived', 'href' => $baseModules . '?status=inactive'),
);

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-module'),
    "<i data-feather='plus' class='icon-14'></i> Add module",
    array('class' => 'cc-btn cc-btn-primary', 'title' => 'Add module', 'data-modal-lg' => '1')
);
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
        <h2>Software catalogue</h2>
    </div>
    <div class="cc-panel-filters">
        <form method="get" action="<?php echo get_uri('control-center/modules'); ?>" class="cc-filter-bar cc-filter-bar-compact">
            <div class="cc-filter-row">
                <select name="status" class="cc-select" aria-label="Status">
                    <?php foreach ($statuses as $value => $label) { ?>
                        <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $status === $value ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <input class="cc-search cc-search-wide" type="search" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Name, key, or route" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/modules'); ?>">Reset</a>
            </div>
        </form>
    </div>
    <?php if (!$modules) { ?>
        <div class="cc-empty">No modules match these filters.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list">
                <thead>
                    <tr>
                        <th class="cc-col-logo"></th>
                        <th>Module</th>
                        <th>Key</th>
                        <th>Route</th>
                        <th class="cc-col-num">Order</th>
                        <th>User access</th>
                        <th class="cc-col-status">Status</th>
                        <th class="cc-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($modules as $module) {
                    $id = (int) ($module['id'] ?? 0);
                    $name = (string) ($module['module_name'] ?? '');
                    $route = trim((string) ($module['route_url'] ?? ''));
                    $provisioning = strtolower(trim((string) ($module['access_provisioning'] ?? 'grant_only')));
                    $provisioningLabel = $provisioning === 'employee_directory' ? 'Employee directory' : 'Grant only';
                    $logoUrl = !empty($module['logo_path']) ? control_center_public_url($module['logo_path']) : '';
                    $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 1));
                    if ($initial === '') {
                        $initial = 'M';
                    }
                    ?>
                    <tr class="cc-row-open" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Edit ' . $name, ENT_QUOTES, 'UTF-8'); ?>">
                        <td class="cc-col-logo">
                            <div class="cc-brand-avatar" title="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if ($logoUrl !== '') { ?>
                                    <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                <?php } else { ?>
                                    <span><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php } ?>
                            </div>
                        </td>
                        <td>
                            <div class="cc-brand-cell">
                                <strong><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></strong>
                            </div>
                        </td>
                        <td><code class="cc-brand-id-chip"><?php echo htmlspecialchars((string) ($module['module_key'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><span class="cc-cell-clip" title="<?php echo htmlspecialchars($route, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($route !== '' ? $route : '—', ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td class="cc-col-num"><?php echo (int) ($module['sort_order'] ?? 0); ?></td>
                        <td><span class="<?php echo $provisioning === 'employee_directory' ? 'cc-chip cc-chip-warn' : 'cc-chip cc-chip-active'; ?>"><?php echo htmlspecialchars($provisioningLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td class="cc-col-status"><span class="<?php echo control_center_status_chip_class($module['status'] ?? ''); ?>"><?php echo htmlspecialchars(str_replace('_', ' ', (string) ($module['status'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td class="cc-col-actions">
                            <div class="cc-action-row">
                                <?php echo modal_anchor(
                                    get_uri('control-center/modal-form-module'),
                                    'Edit',
                                    array(
                                        'class' => 'cc-btn cc-btn-ghost cc-btn-sm',
                                        'title' => 'Edit ' . $name,
                                        'data-post-id' => $id,
                                        'data-modal-lg' => '1',
                                    )
                                ); ?>
                                <button type="button"
                                    class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger cc-module-delete"
                                    data-cc-delete="module"
                                    data-id="<?php echo (int) $id; ?>"
                                    data-title="Delete module"
                                    data-confirm="<?php echo htmlspecialchars('Delete ' . $name . '? It will be removed from the subscription catalogue.', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
                                <span class="cc-row-open-trigger">
                                    <?php echo modal_anchor(
                                        get_uri('control-center/modal-form-module'),
                                        'Open',
                                        array(
                                            'title' => 'Edit ' . $name,
                                            'data-post-id' => $id,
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
    'pageTitle' => $pageTitle ?? 'Modules · Control Center',
    'ccActiveNav' => 'modules',
    'ccTitle' => 'Modules',
    'ccSubtitle' => 'Catalogue used by brand subscriptions. The ERP module list is not changed.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
