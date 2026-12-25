<?php
$subscriptions = isset($subscriptions) && is_array($subscriptions) ? $subscriptions : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$modes = isset($modes) && is_array($modes) ? $modes : array();
$filters = isset($filters) && is_array($filters) ? $filters : array();
$stats = isset($stats) && is_array($stats) ? $stats : array();
$live = isset($live) && is_array($live) ? $live : array();
$planStats = isset($planStats) && is_array($planStats) ? $planStats : array();
$plans = isset($plans) && is_array($plans) ? $plans : control_center_subscription_plans();
$totals = isset($stats['totals']) && is_array($stats['totals']) ? $stats['totals'] : array();
$baseSubUrl = get_uri('control-center/subscriptions');

$kpiCards = array(
    array('key' => 'all', 'label' => 'Subscriptions', 'value' => (int) ($totals['all'] ?? 0), 'icon' => 'layers', 'tone' => 'sky', 'meta' => 'all plans', 'href' => $baseSubUrl),
    array('key' => 'active', 'label' => 'Active', 'value' => (int) ($totals['active'] ?? 0), 'icon' => 'check-circle', 'tone' => 'emerald', 'meta' => 'live now', 'href' => $baseSubUrl . '?status=active'),
    array('key' => 'free', 'label' => 'Free', 'value' => (int) ($planStats['free'] ?? ($totals['trial'] ?? 0)), 'icon' => 'gift', 'tone' => 'amber', 'meta' => 'trial plans', 'href' => $baseSubUrl . '?plan=free'),
    array('key' => 'expired', 'label' => 'Expired', 'value' => (int) ($totals['expired'] ?? 0), 'icon' => 'x-circle', 'tone' => 'rose', 'meta' => 'past due', 'href' => $baseSubUrl . '?status=expired'),
    array('key' => 'suspended', 'label' => 'Suspended', 'value' => (int) ($totals['suspended'] ?? 0), 'icon' => 'pause-circle', 'tone' => 'violet', 'meta' => 'on hold', 'href' => $baseSubUrl . '?status=suspended'),
);

ob_start();
echo modal_anchor(
    get_uri('control-center/modal-form-manage-subscriptions'),
    "<i data-feather='plus' class='icon-14'></i> Add subscription",
    array('class' => 'cc-btn cc-btn-primary', 'title' => 'Add subscription', 'data-modal-lg' => '1')
);
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<?php if (!empty($kpiCards)) { ?>
<div class="cc-kpi-strip cols-auto" id="ccSubKpis">
    <?php foreach ($kpiCards as $card) {
        $href = !empty($card['href']) ? $card['href'] : '#';
        ?>
        <a class="cc-kpi-card tone-<?php echo htmlspecialchars($card['tone'], ENT_QUOTES, 'UTF-8'); ?>" href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" data-kpi-card="<?php echo htmlspecialchars($card['key'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="cc-kpi-card-top">
                <span class="cc-kpi-icon"><i data-feather="<?php echo htmlspecialchars($card['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i></span>
                <span class="cc-kpi-label"><?php echo htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="cc-kpi-value" data-kpi="<?php echo htmlspecialchars($card['key'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo (int) $card['value']; ?></div>
            <?php if (!empty($card['meta'])) { ?>
                <div class="cc-kpi-meta"><?php echo htmlspecialchars($card['meta'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php } ?>
        </a>
    <?php } ?>
</div>
<?php } ?>

<div class="cc-panel cc-panel-compact">
    <div class="cc-panel-head">
        <h2>Plans</h2>
        <?php
        echo modal_anchor(
            get_uri('control-center/modal-form-plan'),
            "<i data-feather='plus' class='icon-14'></i> Add plan",
            array('class' => 'cc-btn cc-btn-primary cc-btn-sm', 'title' => 'Add plan')
        );
        ?>
    </div>
    <div class="table-responsive cc-glide-list">
        <table class="cc-table cc-anim-list">
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Duration</th>
                    <th class="cc-col-num">In use</th>
                    <th class="cc-col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plans as $code => $plan) {
                    $defaults = isset($plan['defaults']) && is_array($plan['defaults']) ? $plan['defaults'] : array();
                    $days = (int) ($defaults['duration_days'] ?? 0);
                    $inUse = (int) ($planStats[$code] ?? 0);
                    ?>
                    <tr class="cc-row-open" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Edit ' . (string) $plan['label'], ENT_QUOTES, 'UTF-8'); ?>">
                        <td>
                            <div class="cc-brand-cell">
                                <strong><?php echo htmlspecialchars((string) $plan['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                <span><?php echo htmlspecialchars((string) ($plan['meta'] ?? $code), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </td>
                        <td><?php echo $days > 0 ? ((int) $days . ' days') : '—'; ?></td>
                        <td class="cc-col-num"><strong><?php echo $inUse; ?></strong></td>
                        <td class="cc-col-actions">
                            <div class="cc-action-row">
                                <?php
                                echo modal_anchor(
                                    get_uri('control-center/modal-form-plan'),
                                    'Edit',
                                    array(
                                        'class' => 'cc-btn cc-btn-ghost cc-btn-sm',
                                        'title' => 'Edit plan',
                                        'data-post-plan_code' => (string) $code,
                                    )
                                );
                                ?>
                                <button type="button"
                                    class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger cc-plan-delete"
                                    data-cc-delete="plan"
                                    data-plan="<?php echo htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-title="Delete plan"
                                    data-confirm="<?php echo htmlspecialchars('Delete ' . (string) $plan['label'] . '? Existing subscriptions keep their current plan until edited.', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
                                <span class="cc-row-open-trigger">
                                    <?php
                                    echo modal_anchor(
                                        get_uri('control-center/modal-form-plan'),
                                        'Open',
                                        array(
                                            'title' => 'Edit plan',
                                            'data-post-plan_code' => (string) $code,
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
</div>

<div class="cc-panel cc-panel-compact">
    <div class="cc-panel-head">
        <h2>Subscriptions</h2>
    </div>

    <div class="cc-panel-filters">
        <?php
        $activeFilterChips = array();
        if (!empty($filters['brand_id'])) {
            foreach ($brands as $b) {
                if (control_center_normalize_brand_id($b['id'] ?? '') === control_center_normalize_brand_id($filters['brand_id'] ?? '')) {
                    $activeFilterChips[] = array('label' => 'Brand: ' . $b['brand_name'], 'clear' => 'brand_id');
                    break;
                }
            }
        }
        if (!empty($filters['module'])) {
            $activeFilterChips[] = array('label' => 'App: ' . $filters['module'], 'clear' => 'module');
        }
        if (!empty($filters['status'])) {
            $activeFilterChips[] = array('label' => 'Status: ' . $filters['status'], 'clear' => 'status');
        }
        if (!empty($filters['plan'])) {
            $activeFilterChips[] = array('label' => 'Plan: ' . control_center_plan_label($filters['plan']), 'clear' => 'plan');
        }
        if (!empty($filters['scope'])) {
            $activeFilterChips[] = array('label' => 'Scope: ' . $filters['scope'], 'clear' => 'scope');
        }
        if (!empty($filters['expiring'])) {
            $activeFilterChips[] = array('label' => 'Expiry: ' . $filters['expiring'], 'clear' => 'expiring');
        }
        if (!empty($filters['integration_mode'])) {
            $activeFilterChips[] = array('label' => 'Mode: ' . $filters['integration_mode'], 'clear' => 'integration_mode');
        }
        if (!empty($filters['q'])) {
            $activeFilterChips[] = array('label' => 'Search: ' . $filters['q'], 'clear' => 'q');
        }

        $clearBase = array();
        foreach ($filters as $fk => $fv) {
            if ($fv !== '' && $fv !== 0 && $fv !== '0') {
                $clearBase[$fk] = $fv;
            }
        }
        ?>
        <form method="get" action="<?php echo get_uri('control-center/subscriptions'); ?>" class="cc-filter-bar cc-filter-bar-compact" id="ccSubFilters">
            <div class="cc-filter-row">
                <select name="brand_id" class="cc-select" aria-label="Brand" title="Brand">
                    <option value="0">Brand</option>
                    <?php foreach ($brands as $b) { ?>
                        <option value="<?php echo htmlspecialchars((string) $b['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (control_center_normalize_brand_id($filters['brand_id'] ?? '') === control_center_normalize_brand_id($b['id'] ?? '')) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars((string) $b['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <select name="status" class="cc-select" aria-label="Status" title="Status">
                    <option value="">Status</option>
                    <?php foreach (array('active', 'inactive', 'suspended', 'expired', 'trial') as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo (($filters['status'] ?? '') === $st) ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php } ?>
                </select>
                <select name="plan" class="cc-select" aria-label="Plan" title="Plan">
                    <option value="">Plan</option>
                    <?php foreach ($plans as $code => $plan) { ?>
                        <option value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>" <?php echo (($filters['plan'] ?? '') === $code) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($plan['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <input class="cc-search cc-filter-search" type="search" name="q" value="<?php echo htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search brand or plan…" aria-label="Search">
                <button class="cc-btn cc-btn-primary cc-btn-sm" type="submit">Apply</button>
                <a class="cc-btn cc-btn-ghost cc-btn-sm" href="<?php echo get_uri('control-center/subscriptions'); ?>">Reset</a>
            </div>
            <?php if (!empty($activeFilterChips)) { ?>
                <div class="cc-filter-chips">
                    <?php foreach ($activeFilterChips as $chip) {
                        $qs = $clearBase;
                        unset($qs[$chip['clear']]);
                        $href = get_uri('control-center/subscriptions') . (empty($qs) ? '' : ('?' . http_build_query($qs)));
                        ?>
                        <span class="cc-filter-chip">
                            <?php echo htmlspecialchars($chip['label'], ENT_QUOTES, 'UTF-8'); ?>
                            <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" title="Clear">×</a>
                        </span>
                    <?php } ?>
                </div>
            <?php } ?>
        </form>
    </div>

    <?php if (empty($subscriptions)) { ?>
        <div class="cc-empty">No subscriptions match these filters.</div>
    <?php } else { ?>
        <div class="table-responsive cc-glide-list">
            <table class="cc-table cc-anim-list" id="ccSubTable">
                <thead>
                    <tr>
                        <th class="cc-col-num">ID</th>
                        <th>Brand</th>
                        <th>Branch</th>
                        <th>Module</th>
                        <th>Plan</th>
                        <th class="cc-col-status">Status</th>
                        <th class="cc-col-date">Expires at</th>
                        <th class="cc-col-date">Updated</th>
                        <th class="cc-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subscriptions as $row) {
                        $brandId = (int) ($row['brand_numeric_id'] ?? 0);
                        $brandCode = (string) (($row['brand_code'] ?? '') !== '' ? $row['brand_code'] : ($row['brand_id'] ?? ''));
                        $brandName = trim((string) ($row['brand_name'] ?? ''));
                        $brandLogo = trim((string) ($row['brand_logo_url'] ?? ''));
                        if ($brandLogo === '' && function_exists('control_center_brand_logo_url')) {
                            $brandLogo = control_center_brand_logo_url(
                                (string) ($row['brandlogo'] ?? ''),
                                function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($row) : ''
                            );
                        }
                        $brandInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brandName !== '' ? $brandName : $brandCode), 0, 1));
                        if ($brandInitial === '') {
                            $brandInitial = 'B';
                        }
                        $subId = (int) ($row['id'] ?? 0);
                        $planCode = function_exists('control_center_resolve_plan_code')
                            ? control_center_resolve_plan_code($row)
                            : (string) ($row['plan_code'] ?? '');
                        $planLabel = function_exists('control_center_plan_label')
                            ? control_center_plan_label($planCode, $row['subscription_status'] ?? '')
                            : ($planCode !== '' ? ucfirst($planCode) : '—');
                        $updated = !empty($row['updated_at']) ? date('d M Y H:i', strtotime($row['updated_at'])) : '—';
                        $expires = !empty($row['expires_at']) ? date('d M Y H:i', strtotime($row['expires_at'])) : '—';
                        $modulesLabel = trim((string) ($row['modules_label'] ?? ($row['module_name'] ?? '')));
                        if ($modulesLabel === '' && !empty($row['module_key'])) {
                            $modulesLabel = (string) $row['module_key'];
                        }
                        if ($modulesLabel === '') {
                            $modulesLabel = 'No applications';
                        }
                        $branchLabel = trim((string) ($row['branch_label'] ?? ($row['branch_name'] ?? '')));
                        if (function_exists('control_center_branch_ids_label')) {
                            $branchLabel = control_center_branch_ids_label($row['branch_id'] ?? '');
                        } elseif ($branchLabel === '' || empty($row['branch_id'])) {
                            $branchLabel = 'No branches';
                        }
                        $editBrandId = $brandCode !== '' ? $brandCode : (string) $brandId;
                        ?>
                        <tr class="cc-row-open" tabindex="0" role="button" aria-label="<?php echo htmlspecialchars('Open subscription ' . $brandCode, ENT_QUOTES, 'UTF-8'); ?>">
                            <td class="cc-col-num"><?php echo $subId; ?></td>
                            <td>
                                <div class="cc-brand-row">
                                    <div class="cc-brand-avatar" aria-hidden="true" title="<?php echo htmlspecialchars($brandName !== '' ? $brandName : $brandCode, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php if ($brandLogo !== '') { ?>
                                            <img src="<?php echo htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                        <?php } else { ?>
                                            <span><?php echo htmlspecialchars($brandInitial, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php } ?>
                                    </div>
                                    <div class="cc-brand-cell">
                                        <strong><?php echo htmlspecialchars($brandName !== '' ? $brandName : $brandCode, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <span><?php echo htmlspecialchars($brandCode !== '' ? $brandCode : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($branchLabel, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="cc-cell-clip" title="<?php echo htmlspecialchars($modulesLabel, ENT_QUOTES, 'UTF-8'); ?>"><?php
                                $shortModules = strlen($modulesLabel) > 36 ? (substr($modulesLabel, 0, 33) . '…') : $modulesLabel;
                                echo htmlspecialchars($shortModules, ENT_QUOTES, 'UTF-8');
                            ?></span></td>
                            <td><span class="<?php echo control_center_status_chip_class($planCode); ?>"><?php echo htmlspecialchars($planLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-status"><span class="<?php echo control_center_status_chip_class($row['subscription_status'] ?? ''); ?>"><?php echo htmlspecialchars((string) ($row['subscription_status'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td class="cc-col-date"><?php echo htmlspecialchars($expires, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="cc-col-date"><?php echo htmlspecialchars($updated, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="cc-col-actions">
                                <div class="cc-action-row">
                                    <?php
                                    echo modal_anchor(
                                        get_uri('control-center/modal-form-manage-subscriptions'),
                                        'Edit',
                                        array(
                                            'class' => 'cc-btn cc-btn-ghost cc-btn-sm',
                                            'title' => 'Edit Subscription',
                                            'data-post-id' => $subId,
                                            'data-post-brand_id' => $editBrandId,
                                            'data-modal-lg' => '1',
                                        )
                                    );
                                    ?>
                                    <button type="button"
                                        class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger cc-sub-delete"
                                        data-cc-delete="subscription"
                                        data-id="<?php echo (int) $subId; ?>"
                                        data-title="Delete subscription"
                                        data-confirm="<?php echo htmlspecialchars('Delete the subscription for ' . ($brandName !== '' ? $brandName : ($brandCode !== '' ? $brandCode : 'this brand')) . '?', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
                                    <span class="cc-row-open-trigger">
                                        <?php
                                        echo modal_anchor(
                                            get_uri('control-center/modal-form-subscription-detail'),
                                            'Details',
                                            array(
                                                'title' => 'Subscription detail',
                                                'data-post-brand_id' => $brandCode,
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
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'subscriptions',
    'ccTitle' => 'Subscriptions',
    'ccSubtitle' => 'Assign plan and expiry per brand, branch, and module.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
?>
