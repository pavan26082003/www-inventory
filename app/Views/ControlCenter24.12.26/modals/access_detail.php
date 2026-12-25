<?php
$detail = isset($detail) && is_array($detail) ? $detail : array();
$brand = isset($detail['brand']) && is_array($detail['brand']) ? $detail['brand'] : array();
$moduleRows = isset($detail['module_rows']) && is_array($detail['module_rows']) ? $detail['module_rows'] : array();
$brandUsers = isset($detail['brand_users']) && is_array($detail['brand_users']) ? $detail['brand_users'] : array();
$stats = isset($detail['stats']) && is_array($detail['stats']) ? $detail['stats'] : array();

$brandId = control_center_normalize_brand_id($brand['brand_id'] ?? ($brand['id'] ?? ''));
if ($brandId === '' || ctype_digit($brandId)) {
    $brandId = control_center_normalize_brand_id($brand['brand_code'] ?? ($brand['id'] ?? ''));
}
$recordId = (string) ($brand['id'] ?? '');
$brandName = function_exists('control_center_clean_label')
    ? control_center_clean_label($brand['brand_name'] ?? ($brand['name'] ?? 'Brand'))
    : trim((string) ($brand['brand_name'] ?? ($brand['name'] ?? 'Brand')));
if ($brandName === '') {
    $brandName = 'Brand';
}
$brandCode = trim((string) ($brand['brand_code'] ?? ($brand['brand_id'] ?? $brandId)));
$allBranchesKey = function_exists('control_center_all_branches_key')
    ? control_center_all_branches_key()
    : 'All branches';
$logo = !empty($brand['brandlogo']) ? control_center_public_url($brand['brandlogo']) : '';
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

$ownerId = 0;
if (function_exists('control_center_brand_owner_id')) {
    $ownerId = (int) control_center_brand_owner_id($brand);
} else {
    $ownerId = (int) ($brand['current_owner_user_id'] ?? 0);
}
$ownerName = function_exists('control_center_user_display_label')
    ? control_center_user_display_label(array(
        'display_name' => $brand['owner_name'] ?? '',
        'email' => $brand['owner_email'] ?? '',
    ), $ownerId)
    : trim((string) ($brand['owner_name'] ?? ''));
if ($ownerName === '' && !empty($brand['owner_email'])) {
    $ownerName = trim((string) $brand['owner_email']);
}
if ($ownerName === '' && $ownerId > 0) {
    $ownerName = 'User #' . $ownerId;
}

// Fallback: expand legacy grants if module_rows not provided.
if (!$moduleRows && !empty($detail['grants']) && is_array($detail['grants'])) {
    foreach ($detail['grants'] as $g) {
        $mk = strtolower(trim((string) ($g['module_key'] ?? '')));
        if ($mk === '') {
            continue;
        }
        $bId = trim((string) ($g['branch_id'] ?? ''));
        $bName = trim((string) ($g['branch_name'] ?? ''));
        $moduleRows[] = array(
            'access_id' => (int) ($g['id'] ?? 0),
            'module_key' => $mk,
            'module_name' => (string) ($g['module_name'] ?? $mk),
            'branch_id' => $bId,
            'branch_name' => $bName,
            'access_status' => (string) ($g['access_status'] ?? 'active'),
        );
    }
}

$moduleCount = (int) ($stats['modules'] ?? count($moduleRows));
$activeModuleCount = (int) ($stats['active_modules'] ?? 0);
if ($activeModuleCount <= 0 && $moduleRows) {
    foreach ($moduleRows as $mr) {
        if (strtolower((string) ($mr['access_status'] ?? '')) === 'active') {
            $activeModuleCount++;
        }
    }
}
$userCount = (int) ($stats['users'] ?? count($brandUsers));
$branchScopes = array();
foreach ($moduleRows as $mr) {
    $bId = trim((string) ($mr['branch_id'] ?? ''));
    $key = ($bId === '' || $bId === '0' || (function_exists('control_center_is_all_branches') && control_center_is_all_branches($bId)))
        ? 'all'
        : $bId;
    $branchScopes[$key] = true;
}
$branchScopeCount = count($branchScopes);

$metaChips = array_values(array_filter(array(
    function_exists('control_center_clean_label') ? control_center_clean_label($brand['industry'] ?? '') : trim((string) ($brand['industry'] ?? '')),
    function_exists('control_center_clean_label') ? control_center_clean_label($brand['brand_category'] ?? '') : trim((string) ($brand['brand_category'] ?? '')),
    function_exists('control_center_clean_label') ? control_center_clean_label($brand['city'] ?? '') : trim((string) ($brand['city'] ?? '')),
)));
?>
<div class="modal-body cc-brand-sheet cc-brand-dossier cc-access-dossier">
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
                    <?php if ($recordId !== '') { ?>
                        <span class="cc-brand-dossier-soft-id">Record #<?php echo htmlspecialchars($recordId, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                    <span class="cc-brand-dossier-fill"><?php echo (int) $moduleCount; ?> modules · <?php echo (int) $userCount; ?> people</span>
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
            <?php if (!empty($brand['owner_email']) && strcasecmp($ownerName, (string) $brand['owner_email']) !== 0) { ?>
                <span><?php echo htmlspecialchars((string) $brand['owner_email'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php } ?>
            <?php if ($ownerId > 0) { ?>
                <span class="cc-brand-dossier-owner-id">#<?php echo (int) $ownerId; ?></span>
            <?php } ?>
        </div>
    </section>

    <div class="cc-brand-dossier-metrics">
        <div class="cc-brand-dossier-metric">
            <strong><?php echo (int) $moduleCount; ?></strong>
            <span>Modules</span>
        </div>
        <div class="cc-brand-dossier-metric">
            <strong><?php echo (int) $activeModuleCount; ?></strong>
            <span>Active</span>
        </div>
        <div class="cc-brand-dossier-metric">
            <strong><?php echo (int) $userCount; ?></strong>
            <span>Users</span>
        </div>
        <div class="cc-brand-dossier-metric is-accent">
            <strong><?php echo (int) $branchScopeCount; ?></strong>
            <span>Branch scopes</span>
        </div>
    </div>

    <div class="cc-brand-sheet-tabs cc-brand-dossier-tabs" role="tablist">
        <button type="button" class="cc-brand-sheet-tab is-active" data-sheet="modules">Modules</button>
        <button type="button" class="cc-brand-sheet-tab" data-sheet="users">Users</button>
    </div>

    <section class="cc-brand-dossier-panel is-active" data-sheet-panel="modules">
        <header class="cc-brand-dossier-panel-head">
            <strong>Module access</strong>
            <span>Brand and branch scopes from Access</span>
        </header>
        <?php if (!$moduleRows) { ?>
            <div class="cc-empty" style="margin:0;">No modules granted for this brand yet.</div>
        <?php } else { ?>
            <div class="cc-access-dossier-list">
                <?php foreach ($moduleRows as $row) {
                    $moduleKey = strtolower(trim((string) ($row['module_key'] ?? '')));
                    if ($moduleKey === '') {
                        continue;
                    }
                    $moduleName = trim((string) ($row['module_name'] ?? $moduleKey));
                    $branchIdVal = trim((string) ($row['branch_id'] ?? ''));
                    $branchNameVal = trim((string) ($row['branch_name'] ?? ''));
                    $isAll = $branchIdVal === ''
                        || $branchIdVal === '0'
                        || (function_exists('control_center_is_all_branches') && control_center_is_all_branches($branchIdVal));
                    if ($isAll) {
                        $branchLabel = $allBranchesKey;
                    } elseif ($branchNameVal !== '' && strcasecmp($branchNameVal, $branchIdVal) !== 0) {
                        $branchLabel = $branchIdVal . ' · ' . $branchNameVal;
                    } else {
                        $branchLabel = $branchIdVal !== '' ? $branchIdVal : $allBranchesKey;
                    }
                    $rowStatus = strtolower(trim((string) ($row['access_status'] ?? 'active')));
                    if ($rowStatus === 'suspended') {
                        $rowStatus = 'disabled';
                    }
                    $accessId = (int) ($row['access_id'] ?? ($row['id'] ?? 0));
                    $editBranch = $isAll ? $allBranchesKey : $branchIdVal;
                    $moduleInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $moduleName), 0, 1));
                    if ($moduleInitial === '') {
                        $moduleInitial = 'M';
                    }
                    ?>
                    <article class="cc-access-dossier-row">
                        <div class="cc-access-dossier-modmark"><?php echo htmlspecialchars($moduleInitial, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="cc-access-dossier-modcopy">
                            <strong><?php echo htmlspecialchars($moduleName, ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span><?php echo htmlspecialchars($branchLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <span class="<?php echo control_center_status_chip_class($rowStatus); ?>">
                            <?php echo htmlspecialchars(ucfirst($rowStatus !== '' ? $rowStatus : '—'), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <div class="cc-access-dossier-actions">
                            <?php
                            echo modal_anchor(
                                get_uri('control-center/modal-form-access'),
                                'Edit',
                                array(
                                    'class' => 'cc-btn cc-btn-ghost cc-btn-sm',
                                    'title' => 'Edit access',
                                    'data-post-scope' => 'brand',
                                    'data-post-edit_brand' => '1',
                                    'data-post-brand_id' => $brandId !== '' ? $brandId : $brandCode,
                                    'data-post-branch_id' => $editBranch,
                                    'data-post-id' => $accessId > 0 ? $accessId : '',
                                    'data-modal-lg' => '1',
                                )
                            );
                            ?>
                            <?php if ($accessId > 0 && $moduleKey !== '') { ?>
                            <button type="button"
                                class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger"
                                data-cc-delete="access"
                                data-access-id="<?php echo (int) $accessId; ?>"
                                data-module-key="<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>"
                                data-title="Delete access"
                                data-confirm="<?php echo htmlspecialchars('Delete ' . $moduleName . ' access for this brand?', ENT_QUOTES, 'UTF-8'); ?>">
                                Delete
                            </button>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </section>

    <section class="cc-brand-dossier-panel" data-sheet-panel="users">
        <header class="cc-brand-dossier-panel-head">
            <strong>People with module access</strong>
            <span>From user_module_access</span>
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
                            'user_id' => $person['user_id'] ?? 0,
                        ), (int) ($person['user_id'] ?? 0))
                        : trim((string) ($person['user_name'] ?? ''));
                    $modules = isset($person['modules']) && is_array($person['modules']) ? $person['modules'] : array();
                    $branches = isset($person['branches']) && is_array($person['branches']) ? $person['branches'] : array();
                    $levels = isset($person['levels']) && is_array($person['levels']) ? $person['levels'] : array();
                    $accessState = strtolower((string) ($person['access_status'] ?? 'inactive'));
                    $modulePreview = array_slice($modules, 0, 4);
                    $moduleExtra = max(0, count($modules) - count($modulePreview));
                    $branchLabel = $branches ? implode(', ', array_slice($branches, 0, 2)) : '—';
                    if (count($branches) > 2) {
                        $branchLabel .= ' +' . (count($branches) - 2);
                    }
                    $levelLabel = $levels ? implode(', ', $levels) : '—';
                    $grantBrandId = (string) (($person['brand_id'] ?? '') !== '' ? $person['brand_id'] : ($brandId !== '' ? $brandId : $brandCode));
                    $userInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $userName !== '' ? $userName : 'U'), 0, 1));
                    ?>
                    <article class="cc-access-dossier-row">
                        <div class="cc-access-dossier-modmark is-user"><?php echo htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="cc-access-dossier-modcopy">
                            <strong><?php echo htmlspecialchars($userName !== '' ? $userName : '—', ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span>
                                #<?php echo (int) ($person['user_id'] ?? 0); ?>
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
                            <span style="margin-top:4px;"><?php echo htmlspecialchars($branchLabel . ' · ' . $levelLabel, ENT_QUOTES, 'UTF-8'); ?></span>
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
                                    'data-post-user_id' => (int) ($person['user_id'] ?? 0),
                                    'data-post-brand_id' => $grantBrandId,
                                    'data-modal-lg' => '1',
                                )
                            ); ?>
                            <?php if ((int) ($person['user_id'] ?? 0) > 0 && $grantBrandId !== '') { ?>
                            <button type="button"
                                class="cc-btn cc-btn-ghost cc-btn-sm cc-link-danger"
                                data-cc-delete="access"
                                data-user-id="<?php echo (int) $person['user_id']; ?>"
                                data-brand-id="<?php echo htmlspecialchars($grantBrandId, ENT_QUOTES, 'UTF-8'); ?>"
                                data-title="Delete access"
                                data-confirm="<?php echo htmlspecialchars('Delete all access for ' . ($userName !== '' ? $userName : 'this person') . ' on this brand?', ENT_QUOTES, 'UTF-8'); ?>">
                                Delete
                            </button>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            </div>
        <?php } ?>
    </section>
</div>
<div class="modal-footer cc-brand-sheet-actions">
    <?php
    echo modal_anchor(
        get_uri('control-center/modal-form-access'),
        'Edit access',
        array(
            'class' => 'cc-btn cc-btn-primary',
            'title' => 'Edit access',
            'data-post-scope' => 'brand',
            'data-post-edit_brand' => '1',
            'data-post-brand_id' => $brandId !== '' ? $brandId : $brandCode,
            'data-post-branch_id' => $allBranchesKey,
            'data-modal-lg' => '1',
        )
    );
    if ($recordId !== '') {
        echo '<a class="cc-btn" href="' . get_uri('control-center/brand/' . rawurlencode($recordId) . '?tab=users') . '">Open brand</a>';
    }
    ?>
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Close</button>
</div>
<script type="text/javascript">
(function ($) {
    if (!$) { return; }
    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('modal-sm modal-lg custom-modal-lg cc-modal-wide cc-modal-brand cc-modal-branch cc-modal-grant cc-modal-access cc-modal-sub')
        .addClass('cc-modal-access-detail');
    $('#ajaxModal').css('z-index', 20050);
    $('.modal-backdrop').css('z-index', 20040);

    $(document).off('click.ccAccessSheet').on('click.ccAccessSheet', '.cc-access-dossier .cc-brand-sheet-tab', function () {
        var key = $(this).attr('data-sheet');
        var $sheet = $(this).closest('.cc-access-dossier');
        $sheet.find('.cc-brand-sheet-tab').removeClass('is-active');
        $(this).addClass('is-active');
        $sheet.find('[data-sheet-panel]').removeClass('is-active');
        $sheet.find('[data-sheet-panel="' + key + '"]').addClass('is-active');
    });
    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
