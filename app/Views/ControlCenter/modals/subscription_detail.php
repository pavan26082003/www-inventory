<?php
$detail = isset($detail) && is_array($detail) ? $detail : array();
$brand = isset($detail['brand']) && is_array($detail['brand']) ? $detail['brand'] : array();
$owner = isset($detail['owner']) && is_array($detail['owner']) ? $detail['owner'] : array();
$subscriptions = isset($detail['subscriptions']) && is_array($detail['subscriptions']) ? $detail['subscriptions'] : array();
$brandUsers = isset($detail['brand_users']) && is_array($detail['brand_users']) ? $detail['brand_users'] : array();

$brandName = function_exists('control_center_clean_label')
    ? control_center_clean_label($brand['brand_name'] ?? ($brand['name'] ?? 'Brand'))
    : trim((string) ($brand['brand_name'] ?? ($brand['name'] ?? 'Brand')));
if ($brandName === '') {
    $brandName = 'Brand';
}
$brandCode = (string) (($brand['brand_code'] ?? '') !== '' ? $brand['brand_code'] : ($brand['brand_id'] ?? ''));
$recordId = (string) ($brand['id'] ?? ($brand['brand_numeric_id'] ?? ''));
$logo = function_exists('control_center_brand_logo_url')
    ? control_center_brand_logo_url((string) ($brand['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($brand) : '')
    : '';
$initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brandName), 0, 1));
if ($initial === '') {
    $initial = 'B';
}
$statusRaw = function_exists('control_center_clean_label')
    ? control_center_clean_label($brand['status'] ?? '')
    : trim((string) ($brand['status'] ?? ''));
$statusLabel = $statusRaw !== '' ? ucfirst($statusRaw) : 'Unknown';
$statusClass = function_exists('control_center_status_chip_class')
    ? control_center_status_chip_class($brand['status'] ?? '')
    : 'cc-chip';

$ownerId = (int) ($owner['id'] ?? (function_exists('control_center_brand_owner_id') ? control_center_brand_owner_id($brand) : 0));
$ownerEmail = trim((string) ($owner['email'] ?? ($brand['owner_email'] ?? '')));
$ownerName = function_exists('control_center_user_display_label')
    ? control_center_user_display_label($owner, $ownerId)
    : trim((string) ($owner['display_name'] ?? ($owner['email'] ?? '')));
if ($ownerName === '' && $ownerEmail !== '') {
    $ownerName = $ownerEmail;
}
if ($ownerName === '' && $ownerId > 0) {
    $ownerName = control_center_grid_id_for_user($ownerId) ?: 'Unmapped user';
}

$row = !empty($subscriptions[0]) && is_array($subscriptions[0]) ? $subscriptions[0] : array();
$subId = (int) ($row['id'] ?? 0);
$planCode = function_exists('control_center_resolve_plan_code') ? control_center_resolve_plan_code($row) : (string) ($row['plan_code'] ?? '');
$planLabel = function_exists('control_center_plan_label') ? control_center_plan_label($planCode, $row['subscription_status'] ?? '') : ($planCode !== '' ? ucfirst($planCode) : '—');
$subStatus = strtolower(trim((string) ($row['subscription_status'] ?? '')));
$created = !empty($row['created_at']) ? date('d M Y H:i', strtotime($row['created_at'])) : '';
$updated = !empty($row['updated_at']) ? date('d M Y H:i', strtotime($row['updated_at'])) : '';
$expires = !empty($row['expires_at']) ? date('d M Y H:i', strtotime($row['expires_at'])) : '';
$branchLabel = trim((string) ($row['branch_label'] ?? ($row['branch_name'] ?? '')));
$branchIdVal = trim((string) ($row['branch_id'] ?? ''));
if (function_exists('control_center_branch_ids_label')) {
    $branchLabel = control_center_branch_ids_label($branchIdVal);
} elseif ($branchLabel === '' || $branchIdVal === '') {
    $branchLabel = 'No branches';
}
$modulesLabel = trim((string) ($row['modules_label'] ?? ($row['module_name'] ?? '')));
$moduleEntries = isset($row['module_plan_entries']) && is_array($row['module_plan_entries'])
    ? $row['module_plan_entries']
    : array();
$moduleEntryCount = count($moduleEntries);
if ($moduleEntryCount <= 0 && $modulesLabel !== '' && strcasecmp($modulesLabel, 'No applications') !== 0) {
    $moduleEntryCount = max(1, substr_count($modulesLabel, ',') + 1);
}

$activeUsers = 0;
foreach ($brandUsers as $person) {
    if (strtolower((string) ($person['access_status'] ?? '')) === 'active') {
        $activeUsers++;
    }
}

$metaChips = array_values(array_filter(array(
    $planLabel !== '—' ? $planLabel : '',
    $subStatus !== '' ? ucfirst($subStatus) : '',
    $branchLabel,
)));

$fmt = static function ($value) {
    $value = trim((string) $value);
    return $value !== '' ? $value : '';
};
?>
<div class="modal-body cc-brand-sheet cc-brand-dossier cc-sub-dossier">
    <section class="cc-brand-dossier-hero">
        <div class="cc-brand-dossier-hero-main">
            <div class="cc-brand-avatar cc-brand-avatar-xl">
                <?php if ($logo !== '') { ?>
                    <img src="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                <?php } else { ?>
                    <span><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php } ?>
            </div>
            <div class="cc-brand-dossier-copy">
                <div class="cc-brand-dossier-title-row">
                    <h3 class="cc-brand-dossier-name"><?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <span class="<?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cc-brand-dossier-id-row">
                    <?php if ($brandCode !== '') { ?>
                        <code class="cc-brand-id-chip"><?php echo htmlspecialchars($brandCode, ENT_QUOTES, 'UTF-8'); ?></code>
                    <?php } ?>
                    <?php if ($subId > 0) { ?>
                        <span class="cc-brand-dossier-soft-id">Subscription #<?php echo (int) $subId; ?></span>
                    <?php } ?>
                    <?php if ($recordId !== '') { ?>
                        <span class="cc-brand-dossier-fill">Record #<?php echo htmlspecialchars($recordId, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                </div>
                <?php if ($metaChips) { ?>
                    <div class="cc-brand-dossier-chips">
                        <?php foreach ($metaChips as $chip) { ?>
                            <span class="cc-brand-dossier-chip"><?php echo htmlspecialchars($chip, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
        <div class="cc-brand-dossier-owner <?php echo $ownerName === '' ? 'is-empty' : ''; ?>">
            <span class="cc-brand-dossier-owner-label">Owner</span>
            <strong><?php echo htmlspecialchars($ownerName !== '' ? $ownerName : 'Not assigned', ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php if ($ownerEmail !== '' && strcasecmp($ownerName, $ownerEmail) !== 0) { ?>
                <span><?php echo htmlspecialchars($ownerEmail, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php } ?>
            <?php if ($ownerId > 0) { ?>
                <span class="cc-brand-dossier-owner-id">#<?php echo (int) $ownerId; ?></span>
            <?php } ?>
        </div>
    </section>

    <div class="cc-brand-dossier-metrics">
        <div class="cc-brand-dossier-metric">
            <strong><?php echo htmlspecialchars($planLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
            <span>Plan</span>
        </div>
        <div class="cc-brand-dossier-metric">
            <strong><?php echo (int) $moduleEntryCount; ?></strong>
            <span>Modules</span>
        </div>
        <div class="cc-brand-dossier-metric">
            <strong><?php echo count($brandUsers); ?></strong>
            <span>Users</span>
        </div>
        <div class="cc-brand-dossier-metric is-accent">
            <strong><?php echo $expires !== '' ? htmlspecialchars(date('d M Y', strtotime($row['expires_at'])), ENT_QUOTES, 'UTF-8') : '—'; ?></strong>
            <span>Expires</span>
        </div>
    </div>

    <div class="cc-brand-sheet-tabs cc-brand-dossier-tabs" role="tablist">
        <button type="button" class="cc-brand-sheet-tab is-active" data-sheet="subscription">Subscription</button>
        <button type="button" class="cc-brand-sheet-tab" data-sheet="modules">Modules</button>
        <button type="button" class="cc-brand-sheet-tab" data-sheet="users">Users</button>
    </div>

    <section class="cc-brand-dossier-panel is-active" data-sheet-panel="subscription">
        <header class="cc-brand-dossier-panel-head">
            <strong>Subscription record</strong>
            <span>Plan, status, and audit dates</span>
        </header>
        <?php if ($subId <= 0) { ?>
            <div class="cc-empty" style="margin:0;">No subscription for this brand.</div>
        <?php } else { ?>
            <div class="cc-brand-dossier-grid">
                <?php
                $facts = array(
                    array('Subscription ID', (string) $subId, true),
                    array('Brand ID', (string) ($row['brand_id'] ?? $brandCode), true),
                    array('Plan', $planLabel, false),
                    array('Status', $subStatus !== '' ? ucfirst($subStatus) : '', false),
                    array('Branch', $branchLabel, false),
                    array('Modules', $modulesLabel !== '' ? $modulesLabel : 'No applications', true),
                    array('Expires at', $expires, false),
                    array('Created at', $created, false),
                    array('Updated at', $updated, false),
                );
                foreach ($facts as $fact) {
                    $label = $fact[0];
                    $value = $fmt($fact[1]);
                    $wide = !empty($fact[2]);
                    $empty = ($value === '');
                    ?>
                    <article class="cc-brand-dossier-fact <?php echo $wide ? 'is-wide' : ''; ?> <?php echo $empty ? 'is-empty' : ''; ?>">
                        <span class="cc-brand-dossier-fact-label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                        <div class="cc-brand-dossier-fact-value <?php echo ($label === 'Subscription ID' || $label === 'Brand ID') ? 'is-mono' : ''; ?>">
                            <?php if ($empty) { ?>
                                <em>Not set</em>
                            <?php } elseif ($label === 'Status') { ?>
                                <span class="<?php echo control_center_status_chip_class($subStatus); ?>"><?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php } else { ?>
                                <?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </section>

    <section class="cc-brand-dossier-panel" data-sheet-panel="modules">
        <header class="cc-brand-dossier-panel-head">
            <strong>Module plans</strong>
            <span>Applications covered by this subscription</span>
        </header>
        <?php if (!$moduleEntries) { ?>
            <div class="cc-empty" style="margin:0;"><?php echo htmlspecialchars($modulesLabel !== '' ? $modulesLabel : 'No module plans recorded.', ENT_QUOTES, 'UTF-8'); ?></div>
        <?php } else { ?>
            <div class="cc-access-dossier-list">
                <?php foreach ($moduleEntries as $entry) {
                    $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
                    $mName = trim((string) ($entry['module_name'] ?? $mk));
                    if ($mName === '') {
                        $mName = $mk !== '' ? $mk : 'Module';
                    }
                    $mPlan = strtolower(trim((string) ($entry['plan'] ?? $entry['plan_code'] ?? '')));
                    $mStatus = strtolower(trim((string) ($entry['status'] ?? $entry['subscription_status'] ?? 'active')));
                    $mInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $mName), 0, 1));
                    if ($mInitial === '') {
                        $mInitial = 'M';
                    }
                    $mPlanLabel = function_exists('control_center_plan_label')
                        ? control_center_plan_label($mPlan, $mStatus)
                        : ($mPlan !== '' ? ucfirst($mPlan) : '—');
                    ?>
                    <article class="cc-access-dossier-row">
                        <div class="cc-access-dossier-modmark"><?php echo htmlspecialchars($mInitial, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="cc-access-dossier-modcopy">
                            <strong><?php echo htmlspecialchars($mName, ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span><?php echo htmlspecialchars(($mk !== '' ? $mk . ' · ' : '') . $mPlanLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <span class="<?php echo control_center_status_chip_class($mStatus); ?>">
                            <?php echo htmlspecialchars(ucfirst($mStatus !== '' ? $mStatus : '—'), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <div class="cc-access-dossier-actions">
                            <span class="cc-brand-dossier-chip"><?php echo htmlspecialchars($mPlanLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </section>

    <section class="cc-brand-dossier-panel" data-sheet-panel="users">
        <header class="cc-brand-dossier-panel-head">
            <strong>People with module access</strong>
            <span><?php echo (int) $activeUsers; ?> active · from user_module_access</span>
        </header>
        <?php if (!$brandUsers) { ?>
            <div class="cc-empty" style="margin:0;">No users have module access for this brand yet.</div>
        <?php } else { ?>
            <div class="cc-access-dossier-list">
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
                    $accessState = strtolower((string) ($person['access_status'] ?? 'inactive'));
                    $modulePreview = array_slice($modules, 0, 4);
                    $moduleExtra = max(0, count($modules) - count($modulePreview));
                    $userInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $userName !== '' ? $userName : 'U'), 0, 1));
                    $grantBrandId = (string) (($person['brand_id'] ?? '') !== '' ? $person['brand_id'] : $brandCode);
                    ?>
                    <article class="cc-access-dossier-row">
                        <div class="cc-access-dossier-modmark is-user"><?php echo htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="cc-access-dossier-modcopy">
                            <strong><?php echo htmlspecialchars($userName !== '' ? $userName : '—', ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span>
                                <?php echo htmlspecialchars($personGrid !== '' ? $personGrid : '—', ENT_QUOTES, 'UTF-8'); ?>
                                · <?php echo htmlspecialchars((string) (($person['user_email'] ?? '') !== '' ? $person['user_email'] : '—'), ENT_QUOTES, 'UTF-8'); ?>
                                · <?php echo (int) ($person['active_count'] ?? 0); ?> active / <?php echo (int) ($person['grant_count'] ?? 0); ?> grants
                            </span>
                            <div class="cc-brand-dossier-chips" style="margin-top:6px;">
                                <?php foreach ($modulePreview as $moduleName) { ?>
                                    <span class="cc-brand-dossier-chip"><?php echo htmlspecialchars((string) $moduleName, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php } ?>
                                <?php if ($moduleExtra > 0) { ?>
                                    <span class="cc-brand-dossier-chip">+<?php echo (int) $moduleExtra; ?></span>
                                <?php } ?>
                            </div>
                        </div>
                        <span class="<?php echo control_center_status_chip_class($accessState); ?>">
                            <?php echo htmlspecialchars(ucfirst($accessState), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <div class="cc-access-dossier-actions">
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
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </section>
</div>
<div class="modal-footer cc-brand-sheet-actions">
    <?php if ($subId > 0) { ?>
        <button type="button"
            class="cc-btn cc-btn-ghost cc-link-danger"
            id="ccSubDetailDelete"
            data-cc-delete="subscription"
            data-id="<?php echo (int) $subId; ?>"
            data-title="Delete subscription"
            data-confirm="Delete this subscription?">Delete</button>
        <?php
        echo modal_anchor(
            get_uri('control-center/modal-form-manage-subscriptions'),
            'Edit',
            array(
                'class' => 'cc-btn cc-btn-primary',
                'title' => 'Edit subscription',
                'data-post-id' => $subId,
                'data-modal-lg' => '1',
            )
        );
        ?>
    <?php } else { ?>
        <?php
        echo modal_anchor(
            get_uri('control-center/modal-form-manage-subscriptions'),
            'Add subscription',
            array(
                'class' => 'cc-btn cc-btn-primary',
                'title' => 'Add subscription',
                'data-post-brand_id' => $brandCode,
                'data-modal-lg' => '1',
            )
        );
        ?>
    <?php } ?>
    <?php if ($recordId !== '') { ?>
        <a class="cc-btn" href="<?php echo get_uri('control-center/brand/' . rawurlencode($recordId)); ?>">Open brand</a>
    <?php } ?>
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Close</button>
</div>
<script type="text/javascript">
(function ($) {
    if (!$) { return; }
    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('modal-sm modal-lg custom-modal-lg cc-modal-wide cc-modal-brand cc-modal-branch cc-modal-grant cc-modal-access cc-modal-sub')
        .addClass('cc-modal-sub-detail');
    $('#ajaxModal').css('z-index', 20050);
    $('.modal-backdrop').css('z-index', 20040);

    $(document).off('click.ccSubSheet').on('click.ccSubSheet', '.cc-sub-dossier .cc-brand-sheet-tab', function () {
        var key = $(this).attr('data-sheet');
        var $sheet = $(this).closest('.cc-sub-dossier');
        $sheet.find('.cc-brand-sheet-tab').removeClass('is-active');
        $(this).addClass('is-active');
        $sheet.find('[data-sheet-panel]').removeClass('is-active');
        $sheet.find('[data-sheet-panel="' + key + '"]').addClass('is-active');
    });

    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
