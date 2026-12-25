<?php
$row = isset($row) && is_array($row) ? $row : array();
$grants = isset($grants) && is_array($grants) ? $grants : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$branches = isset($branches) && is_array($branches) ? $branches : array();
$levelOptions = isset($levelOptions) && is_array($levelOptions) && $levelOptions
    ? $levelOptions
    : array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted');
$mode = strtolower(trim((string) ($mode ?? 'edit')));
$userId = (int) ($userId ?? ($row['user_id'] ?? 0));
$brandId = (string) ($brandId ?? ($row['brand_id'] ?? ''));
$userGridEarly = trim((string) ($row['grid_id'] ?? ''));
$isAdd = ($mode === 'add') || ($userId <= 0 && $userGridEarly === '' && empty($grants));
$userGrid = trim((string) ($row['grid_id'] ?? ''));
if ($userGrid === '' && $userId > 0 && function_exists('control_center_grid_id_for_user')) {
    $userGrid = (string) control_center_grid_id_for_user($userId);
}
$userLabel = function_exists('control_center_user_display_label')
    ? control_center_user_display_label(array(
        'display_name' => $row['user_name'] ?? '',
        'email' => $row['user_email'] ?? '',
        'grid_id' => $userGrid,
    ), $userId)
    : trim((string) ($row['user_name'] ?? ''));
if ($userLabel === '' && $userId > 0) {
    $emailFallback = trim((string) ($row['user_email'] ?? ''));
    $userLabel = $emailFallback !== '' ? $emailFallback : ($userGrid !== '' ? $userGrid : 'Unmapped user');
}
$brandName = function_exists('control_center_clean_label')
    ? control_center_clean_label($row['brand_name'] ?? '')
    : (string) ($row['brand_name'] ?? '');
if ($brandName === '' && $brandId !== '') {
    $brandName = 'Brand #' . $brandId;
}
$userStatus = strtolower(trim((string) ($row['user_status'] ?? 'inactive')));
if (!in_array($userStatus, array('active', 'inactive', 'suspended', 'archived'), true)) {
    $userStatus = 'inactive';
}
$userEmail = trim((string) ($row['user_email'] ?? ''));
$masterIds = function_exists('control_center_master_user_ids') ? control_center_master_user_ids() : array(177);
$isMaster = in_array($userId, $masterIds, true) || in_array((int) ($row['external_user_id'] ?? 0), $masterIds, true);
$userStatusOptions = array('active', 'inactive', 'suspended');
if ($userStatus === 'archived') {
    $userStatusOptions[] = 'archived';
}
$saveModulesUrl = (string) ($saveModulesUrl ?? get_uri('api/v1/control-center/save-user-modules'));
$createAccessUrl = (string) ($createAccessUrl ?? get_uri('api/v1/control-center/create-user-access'));
$searchUsersUrl = (string) ($searchUsersUrl ?? get_uri('api/v1/control-center/search-users'));
$brandBranchesUrl = (string) ($brandBranchesUrl ?? get_uri('api/v1/control-center/brand-branches'));
$userModuleGrantsUrl = (string) ($userModuleGrantsUrl ?? get_uri('api/v1/control-center/user-module-grants'));
$canEdit = !$isAdd && ($userId > 0 || preg_match('/^[A-Za-z0-9]{20}$/', $userGrid)) && $brandId !== '' && $grants;
$brandCode = function_exists('control_center_clean_label')
    ? control_center_clean_label($row['brand_code'] ?? '')
    : trim((string) ($row['brand_code'] ?? ''));
$initialSource = preg_replace('/^user\s*#?\s*\d+$/i', '', trim((string) $userLabel));
$initialSource = trim(preg_replace('/[#0-9]+/', ' ', (string) $initialSource));
$initials = '';
if ($initialSource !== '' && stripos($initialSource, '@') === false) {
    $initialParts = preg_split('/\s+/', $initialSource);
    if (is_array($initialParts)) {
        foreach ($initialParts as $part) {
            $part = preg_replace('/[^A-Za-z]/', '', (string) $part);
            if ($part === '') {
                continue;
            }
            $initials .= strtoupper(substr($part, 0, 1));
            if (strlen($initials) >= 2) {
                break;
            }
        }
    }
}
if ($initials === '' && $userEmail !== '' && strpos($userEmail, '@') !== false) {
    $initials = strtoupper(substr($userEmail, 0, 1));
}
if ($initials === '') {
    $initials = $userGrid !== '' ? strtoupper(substr($userGrid, 0, 2)) : 'U';
}
$activeGrantCount = 0;
foreach ($grants as $grantCountRow) {
    if (strtolower((string) ($grantCountRow['access_status'] ?? '')) === 'active') {
        $activeGrantCount++;
    }
}
$existingModuleKeys = array();
foreach ($grants as $grantProp) {
    $mk = strtolower(trim((string) ($grantProp['module_key'] ?? '')));
    if ($mk !== '') {
        $existingModuleKeys[$mk] = true;
    }
}
if (!empty($checkedModules) && is_array($checkedModules)) {
    foreach ($checkedModules as $ck) {
        $mk = strtolower(trim((string) $ck));
        if ($mk !== '') {
            $existingModuleKeys[$mk] = true;
        }
    }
}
$moduleProvisioningByKey = array();
foreach ($modules as $moduleRow) {
    $mk = strtolower(trim((string) ($moduleRow['module_key'] ?? '')));
    if ($mk === '') {
        continue;
    }
    $prov = strtolower(trim((string) ($moduleRow['access_provisioning'] ?? 'grant_only')));
    if (!in_array($prov, array('grant_only', 'employee_directory'), true)) {
        $prov = 'grant_only';
    }
    $moduleProvisioningByKey[$mk] = $prov;
}
$moduleTotal = count($modules);
$checkedCount = count($existingModuleKeys);
?>
<form id="cc-role-form" class="cc-mini-form cc-brand-form cc-grant-pro <?php echo $isAdd ? 'cc-role-form-add' : 'cc-role-form-edit'; ?>" novalidate>
<?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
<input type="hidden" name="replace_modules" value="<?php echo $isAdd ? '1' : '0'; ?>">
    <div class="modal-body clearfix">
        <div class="cc-brand-stack">
            <?php if ($isAdd) { ?>
                <div class="cc-grant-pro-stack cc-role-dossier-add">
                    <section class="cc-role-add-hero">
                        <div>
                            <h3 class="cc-brand-dossier-name" style="font-size:1.1rem;">Add user access</h3>
                            <p class="cc-grant-pro-lead" style="margin:6px 0 0;">Search a person, choose brand and branch, then pick modules. One save creates every selected grant.</p>
                        </div>
                        <div class="cc-brand-dossier-chips">
                            <span class="cc-brand-dossier-chip"><?php echo (int) count($brands); ?> brands</span>
                            <span class="cc-brand-dossier-chip"><?php echo (int) $moduleTotal; ?> apps</span>
                        </div>
                    </section>

                    <section class="cc-grant-section">
                        <div class="cc-grant-section-head">
                            <h3 class="cc-grant-section-title">Person</h3>
                        </div>
                        <div class="cc-field cc-grant-user-pick">
                            <label for="cc-role-user-search">User <span class="text-danger">*</span></label>
                            <input type="hidden" name="grid_id" id="cc-role-user-id" value="" required>
                            <div class="cc-user-pick">
                                <div class="cc-user-pick-selected" id="cc-role-user-selected" hidden>
                                    <span class="cc-grant-avatar" id="cc-role-user-avatar" aria-hidden="true">U</span>
                                    <div class="cc-grant-identity">
                                        <strong id="cc-role-user-name">—</strong>
                                        <span id="cc-role-user-meta">—</span>
                                    </div>
                                    <button type="button" class="cc-btn cc-btn-ghost cc-btn-sm" id="cc-role-user-clear">Change</button>
                                </div>
                                <div class="cc-user-pick-search" id="cc-role-user-search-wrap">
                                    <input type="search" id="cc-role-user-search" class="form-control" placeholder="Search name, email, or grid ID" autocomplete="off" aria-autocomplete="list" aria-controls="cc-role-user-results">
                                    <div id="cc-role-user-results" class="cc-user-results" hidden role="listbox"></div>
                                </div>
                            </div>
                            <p class="cc-brand-id-hint">Type to search, then click a result to select.</p>
                        </div>
                    </section>

                    <section class="cc-grant-section">
                        <div class="cc-grant-section-head">
                            <h3 class="cc-grant-section-title">Scope</h3>
                        </div>
                        <div class="cc-grant-who-grid">
                            <div class="cc-field">
                                <label>Brand <span class="text-danger">*</span></label>
                                <select name="brand_id" id="cc-role-brand" class="cc-grant-brand-native" required>
                                    <option value="">Select brand</option>
                                    <?php foreach ($brands as $brand) {
                                        $optId = control_center_normalize_brand_id($brand['brand_code'] ?? ($brand['id'] ?? ''));
                                        if ($optId === '' || ctype_digit($optId)) {
                                            continue;
                                        }
                                        $optName = function_exists('control_center_clean_label')
                                            ? control_center_clean_label($brand['brand_name'] ?? '')
                                            : trim((string) ($brand['brand_name'] ?? ''));
                                        if ($optName === '') {
                                            $optName = $optId;
                                        }
                                        $logo = function_exists('control_center_brand_logo_url')
                                            ? control_center_brand_logo_url((string) ($brand['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($brand) : '')
                                            : '';
                                        $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $optName), 0, 1));
                                        if ($initial === '') {
                                            $initial = 'B';
                                        }
                                        ?>
                                        <option value="<?php echo htmlspecialchars($optId, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-logo="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-initial="<?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-name="<?php echo htmlspecialchars($optName, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-code="<?php echo htmlspecialchars($optId, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($optName . ' · ' . $optId, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                                <div class="cc-brand-pick" id="cc-role-brand-pick">
                                    <button type="button" class="cc-brand-pick-btn" id="cc-role-brand-btn" aria-haspopup="listbox" aria-expanded="false">
                                        <span class="cc-brand-avatar cc-brand-pick-logo" id="cc-role-brand-logo"><span>B</span></span>
                                        <span class="cc-brand-pick-copy">
                                            <span class="cc-brand-pick-name" id="cc-role-brand-name">Select brand</span>
                                            <span class="cc-brand-pick-code" id="cc-role-brand-code" hidden></span>
                                        </span>
                                        <span class="cc-brand-pick-caret" aria-hidden="true"></span>
                                    </button>
                                    <div class="cc-brand-pick-menu" id="cc-role-brand-menu" hidden role="listbox">
                                        <div class="cc-brand-pick-search-wrap">
                                            <input type="search" class="cc-brand-pick-search" id="cc-role-brand-search" placeholder="Search brands…" autocomplete="off">
                                        </div>
                                        <div class="cc-brand-pick-list" id="cc-role-brand-list"></div>
                                        <p class="cc-brand-pick-empty" id="cc-role-brand-empty" hidden>No brands match</p>
                                    </div>
                                </div>
                            </div>
                            <div class="cc-field">
                                <label>Branches <span class="text-danger">*</span></label>
                                <input type="hidden" name="branch_id" id="cc-role-branch-hidden" value="[]">
                                <div class="cc-branch-check-toolbar">
                                    <button type="button" class="cc-link" id="cc-role-branch-all">Select all</button>
                                    <button type="button" class="cc-link" id="cc-role-branch-none">Clear</button>
                                </div>
                                <div id="cc-role-branch-list" class="cc-branch-check-list">
                                    <?php foreach ($branches as $branch) {
                                        $bId = strtoupper(trim((string) ($branch['id'] ?? '')));
                                        if ($bId === '' || (function_exists('control_center_is_legacy_all_branches') && control_center_is_legacy_all_branches($bId))) {
                                            continue;
                                        }
                                        $bName = trim((string) ($branch['branch_name'] ?? ''));
                                        $bLabel = ($bName !== '' && strcasecmp($bName, $bId) !== 0) ? ($bId . ' - ' . $bName) : $bId;
                                        ?>
                                        <label class="cc-branch-check">
                                            <input type="checkbox" class="cc-role-branch-check" value="<?php echo htmlspecialchars($bId, ENT_QUOTES, 'UTF-8'); ?>">
                                            <span><?php echo htmlspecialchars($bLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </label>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="cc-grant-section">
                        <div class="cc-grant-section-head">
                            <h3 class="cc-grant-section-title">Modules</h3>
                        </div>
                        <div class="cc-field">
                            <div class="cc-grant-mod-head">
                                <label>Software modules <span class="text-danger">*</span></label>
                                <label class="cc-grant-all-check">
                                    <input type="checkbox" id="cc-role-modules-all" <?php echo ($moduleTotal > 0 && $checkedCount === $moduleTotal) ? 'checked' : ''; ?>>
                                    <span>All</span>
                                </label>
                            </div>
                            <div class="cc-grant-mod-grid" id="cc-role-module-list">
                                <?php if (!$modules) { ?>
                                    <p class="cc-brand-id-hint">No modules in catalogue.</p>
                                <?php } else {
                                    foreach ($modules as $module) {
                                        $key = strtolower(trim((string) ($module['module_key'] ?? '')));
                                        if ($key === '') {
                                            continue;
                                        }
                                        $label = trim((string) ($module['module_name'] ?? $key));
                                        $already = isset($existingModuleKeys[$key]);
                                        $provisioning = strtolower(trim((string) ($module['access_provisioning'] ?? 'grant_only')));
                                        if (!in_array($provisioning, array('grant_only', 'employee_directory'), true)) {
                                            $provisioning = 'grant_only';
                                        }
                                        $logoUrl = !empty($module['logo_path']) && function_exists('control_center_public_url')
                                            ? control_center_public_url($module['logo_path'])
                                            : '';
                                        $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $label), 0, 1));
                                        if ($initial === '') {
                                            $initial = 'M';
                                        }
                                        ?>
                                        <label class="cc-grant-mod-item<?php echo $already ? ' is-on' : ''; ?>"
                                               data-provisioning="<?php echo htmlspecialchars($provisioning, ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="checkbox" name="modules[]" class="cc-role-module-check" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"
                                                   data-provisioning="<?php echo htmlspecialchars($provisioning, ENT_QUOTES, 'UTF-8'); ?>"
                                                   <?php echo $already ? 'checked' : ''; ?>>
                                            <span class="cc-grant-mod-logo" aria-hidden="true">
                                                <?php if ($logoUrl !== '') { ?>
                                                    <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                                <?php } else { ?>
                                                    <span><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                                <?php } ?>
                                            </span>
                                            <span class="cc-grant-mod-copy">
                                                <strong><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong>
                                            </span>
                                        </label>
                                    <?php }
                                } ?>
                            </div>
                            <p class="cc-brand-id-hint" id="cc-grant-existing-hint" hidden></p>
                            <p class="cc-brand-id-hint" id="cc-role-apps-count"><?php echo (int) $checkedCount; ?> selected</p>
                        </div>
                    </section>

                    <section class="cc-grant-section">
                        <div class="cc-grant-section-head">
                            <h3 class="cc-grant-section-title">Defaults</h3>
                        </div>
                        <div class="cc-grant-defaults-grid">
                            <div class="cc-field">
                                <label for="cc-role-level">Access level <span class="text-danger">*</span></label>
                                <select name="access_level" id="cc-role-level" class="form-control" required>
                                    <?php foreach ($levelOptions as $item) { ?>
                                        <option value="<?php echo $item; ?>" <?php echo $item === 'viewer' ? 'selected' : ''; ?>><?php echo ucfirst($item); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="cc-field">
                                <label for="cc-role-status">Access status <span class="text-danger">*</span></label>
                                <select name="access_status" id="cc-role-status" class="form-control" required>
                                    <?php foreach (array('active', 'inactive', 'suspended') as $st) { ?>
                                        <option value="<?php echo $st; ?>" <?php echo $st === 'active' ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                    </section>
                </div>
            <?php } elseif (!$canEdit) { ?>
                <p class="cc-brand-id-hint">Access records are created when a module adds the user. Use <strong>Add user access</strong> to grant applications from Control Center.</p>
            <?php } else { ?>
                <input type="hidden" name="grid_id" value="<?php echo htmlspecialchars($userGrid, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="original_brand_id" value="<?php echo htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="cc-role-dossier cc-brand-full">
                <section class="cc-brand-dossier-hero cc-role-dossier-hero">
                    <div class="cc-brand-dossier-hero-main">
                        <div class="cc-brand-avatar cc-brand-avatar-xl" aria-hidden="true"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="cc-brand-dossier-copy cc-grant-identity">
                            <div class="cc-brand-dossier-title-row">
                                <h3 class="cc-brand-dossier-name"><?php echo htmlspecialchars($userLabel !== '' ? $userLabel : ($userGrid !== '' ? $userGrid : 'Unmapped user'), ENT_QUOTES, 'UTF-8'); ?></h3>
                                <span class="<?php echo control_center_status_chip_class($userStatus); ?>"><?php echo htmlspecialchars(ucfirst($userStatus), ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="cc-role-dossier-meta">
                                <span>Grid <?php echo htmlspecialchars($userGrid !== '' ? $userGrid : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                                <span><?php echo htmlspecialchars($userEmail !== '' ? $userEmail : 'No email on file', ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="cc-brand-dossier-chips">
                                <span class="cc-brand-dossier-chip"><?php echo (int) $activeGrantCount; ?> active · <?php echo count($grants); ?> grants</span>
                            </div>
                            <div class="cc-field cc-grant-company-field">
                                <label for="cc-role-edit-brand">Company</label>
                                <select name="brand_id" id="cc-role-edit-brand" required>
                                    <?php
                                    $brandOptionSelected = false;
                                    foreach ($brands as $brandOption) {
                                        $optionId = trim((string) ($brandOption['id'] ?? ''));
                                        if ($optionId === '') {
                                            continue;
                                        }
                                        $optionName = trim((string) ($brandOption['brand_name'] ?? ''));
                                        $optionLabel = $optionName !== '' ? ($optionName . ' · ' . $optionId) : $optionId;
                                        $isCurrentBrand = strcasecmp($optionId, $brandId) === 0
                                            || ($brandCode !== '' && strcasecmp($optionId, $brandCode) === 0);
                                        if ($isCurrentBrand) {
                                            $brandOptionSelected = true;
                                        }
                                        ?>
                                        <option value="<?php echo htmlspecialchars($optionId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isCurrentBrand ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($optionLabel, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php } ?>
                                    <?php if (!$brandOptionSelected && $brandId !== '') { ?>
                                        <option value="<?php echo htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8'); ?>" selected>
                                            <?php echo htmlspecialchars($brandName !== '' ? ($brandName . ' · ' . $brandId) : $brandId, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="cc-brand-dossier-owner cc-grant-user-status">
                        <span class="cc-brand-dossier-owner-label">Account status</span>
                        <label for="cc-user-status" class="sr-only">Account status</label>
                        <select id="cc-user-status" name="user_status" required <?php echo $isMaster ? 'disabled' : ''; ?>>
                            <?php foreach ($userStatusOptions as $status) { ?>
                                <option value="<?php echo $status; ?>" <?php echo $userStatus === $status ? 'selected' : ''; ?>><?php echo ucfirst($status); ?></option>
                            <?php } ?>
                        </select>
                        <span><?php echo $isMaster ? 'This admin account stays active.' : 'Inactive or suspended stops sign-in.'; ?></span>
                        <?php if ($isMaster) { ?>
                            <input type="hidden" name="user_status" value="active">
                        <?php } ?>
                    </div>
                </section>

                <div class="cc-brand-dossier-metrics cc-role-dossier-metrics">
                    <div class="cc-brand-dossier-metric">
                        <strong><?php echo count($grants); ?></strong>
                        <span>Grants</span>
                    </div>
                    <div class="cc-brand-dossier-metric">
                        <strong><?php echo (int) $activeGrantCount; ?></strong>
                        <span>Active</span>
                    </div>
                    <div class="cc-brand-dossier-metric">
                        <strong><?php echo (int) $moduleTotal; ?></strong>
                        <span>Catalogue</span>
                    </div>
                    <div class="cc-brand-dossier-metric is-accent">
                        <strong><?php echo max(0, (int) $moduleTotal - (int) $checkedCount); ?></strong>
                        <span>Can add</span>
                    </div>
                </div>

                <div class="cc-grant-apps">
                    <div class="cc-grant-apps-head">
                        <div>
                            <label for="cc-grant-search">Applications</label>
                            <span><?php echo (int) $activeGrantCount; ?> active of <?php echo count($grants); ?></span>
                        </div>
                        <input id="cc-grant-search" class="cc-grant-search" type="search" placeholder="Search application or level" aria-label="Search applications" autocomplete="off">
                    </div>
                    <div class="cc-status-list cc-grant-grid">
                        <?php foreach ($grants as $grant) {
                            $grantId = (int) ($grant['id'] ?? 0);
                            $label = trim((string) ($grant['module_name'] ?? ''));
                            if ($label === '') {
                                $label = (string) ($grant['module_key'] ?? '');
                            }
                            $moduleKey = trim((string) ($grant['module_key'] ?? ''));
                            $moduleKeyNorm = strtolower($moduleKey);
                            $provisioning = $moduleProvisioningByKey[$moduleKeyNorm] ?? 'grant_only';
                            $isEmployeeDir = ($provisioning === 'employee_directory');
                            $current = strtolower((string) ($grant['access_status'] ?? 'active'));
                            $level = strtolower((string) ($grant['access_level'] ?? 'viewer'));
                            if ($isEmployeeDir) {
                                $level = 'owner';
                            } elseif (!in_array($level, $levelOptions, true)) {
                                $level = 'viewer';
                            }
                            $grantBranchId = trim((string) ($grant['branch_id'] ?? ''));
                            $grantBranchIds = function_exists('control_center_decode_branch_ids')
                                ? control_center_decode_branch_ids($grantBranchId)
                                : array();
                            $grantBranchLookup = array_fill_keys($grantBranchIds, true);
                            $branchName = function_exists('control_center_branch_ids_label')
                                ? control_center_branch_ids_label($grantBranchId)
                                : ($grantBranchId !== '' ? $grantBranchId : 'No branches');
                            $grantBranchJson = function_exists('control_center_encode_branch_ids')
                                ? control_center_encode_branch_ids($grantBranchIds)
                                : '[]';
                            $detail = $moduleKey !== '' && strcasecmp($moduleKey, $label) !== 0 ? $moduleKey : '';
                            if ($branchName !== '') {
                                $detail = trim($detail . ($detail !== '' ? ' · ' : '') . $branchName);
                            }
                            if ($isEmployeeDir) {
                                $detail = trim($detail . ($detail !== '' ? ' · ' : '') . 'Employee directory');
                            }
                            $appInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $label), 0, 1));
                            if ($appInitial === '') {
                                $appInitial = 'A';
                            }
                            ?>
                            <div class="cc-status-row cc-grant-row cc-grant-card" data-access="<?php echo htmlspecialchars($current, ENT_QUOTES, 'UTF-8'); ?>" data-provisioning="<?php echo htmlspecialchars($provisioning, ENT_QUOTES, 'UTF-8'); ?>">
                                <div class="cc-grant-card-top">
                                    <span class="cc-grant-card-mark" aria-hidden="true"><?php echo htmlspecialchars($appInitial, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <span class="cc-grant-card-copy">
                                        <strong><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <small><?php echo htmlspecialchars($detail, ENT_QUOTES, 'UTF-8'); ?></small>
                                    </span>
                                </div>
                                <div class="cc-grant-card-controls">
                                    <label class="cc-grant-card-field">
                                        <span>Application</span>
                                        <select class="cc-grant-module" name="module[<?php echo $grantId; ?>]" required aria-label="Application for <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php
                                            $moduleListed = false;
                                            foreach ($modules as $moduleOption) {
                                                $optionKey = strtolower(trim((string) ($moduleOption['module_key'] ?? '')));
                                                if ($optionKey === '') {
                                                    continue;
                                                }
                                                $optionName = trim((string) ($moduleOption['module_name'] ?? ''));
                                                if ($optionName === '') {
                                                    $optionName = $optionKey;
                                                }
                                                $optionProv = strtolower(trim((string) ($moduleOption['access_provisioning'] ?? 'grant_only')));
                                                if (!in_array($optionProv, array('grant_only', 'employee_directory'), true)) {
                                                    $optionProv = 'grant_only';
                                                }
                                                $isCurrentModule = strcasecmp($optionKey, $moduleKeyNorm) === 0;
                                                if ($isCurrentModule) {
                                                    $moduleListed = true;
                                                }
                                                ?>
                                                <option value="<?php echo htmlspecialchars($optionKey, ENT_QUOTES, 'UTF-8'); ?>" data-provisioning="<?php echo htmlspecialchars($optionProv, ENT_QUOTES, 'UTF-8'); ?>" data-label="<?php echo htmlspecialchars($optionName, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isCurrentModule ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($optionName . ' · ' . $optionKey, ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php } ?>
                                            <?php if (!$moduleListed && $moduleKeyNorm !== '') { ?>
                                                <option value="<?php echo htmlspecialchars($moduleKeyNorm, ENT_QUOTES, 'UTF-8'); ?>" data-provisioning="<?php echo htmlspecialchars($provisioning, ENT_QUOTES, 'UTF-8'); ?>" data-label="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>" selected>
                                                    <?php echo htmlspecialchars($label . ' · ' . $moduleKeyNorm, ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </label>
                                    <div class="cc-grant-card-field">
                                        <span>Branches</span>
                                        <input type="hidden" class="cc-grant-branch-hidden" name="branch[<?php echo $grantId; ?>]" value="<?php echo htmlspecialchars($grantBranchJson, ENT_QUOTES, 'UTF-8'); ?>">
                                        <div class="cc-branch-check-list cc-grant-branch-list" data-grant="<?php echo (int) $grantId; ?>">
                                            <?php foreach ($branches as $branchOption) {
                                                $optionBranchId = strtoupper(trim((string) ($branchOption['id'] ?? '')));
                                                if ($optionBranchId === '' || (function_exists('control_center_is_legacy_all_branches') && control_center_is_legacy_all_branches($optionBranchId))) {
                                                    continue;
                                                }
                                                $optionBranchName = trim((string) ($branchOption['branch_name'] ?? ''));
                                                $optionBranchLabel = ($optionBranchName !== '' && strcasecmp($optionBranchName, $optionBranchId) !== 0)
                                                    ? ($optionBranchName . ' · ' . $optionBranchId)
                                                    : $optionBranchId;
                                                $isCurrentBranch = isset($grantBranchLookup[$optionBranchId]);
                                                ?>
                                                <label class="cc-branch-check">
                                                    <input type="checkbox" class="cc-grant-branch-check" value="<?php echo htmlspecialchars($optionBranchId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isCurrentBranch ? 'checked' : ''; ?>>
                                                    <span><?php echo htmlspecialchars($optionBranchLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                                </label>
                                            <?php } ?>
                                        </div>
                                    </div>
                                    <label class="cc-grant-card-field">
                                        <span>Level</span>
                                        <select class="cc-grant-level" name="level[<?php echo $grantId; ?>]" required aria-label="Level for <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isEmployeeDir ? 'title="Employee-directory apps are Owner only"' : ''; ?>>
                                            <?php foreach ($levelOptions as $item) { ?>
                                                <option value="<?php echo $item; ?>" <?php echo $level === $item ? 'selected' : ''; ?> <?php echo ($isEmployeeDir && $item !== 'owner') ? 'disabled' : ''; ?>><?php echo ucfirst($item); ?></option>
                                            <?php } ?>
                                        </select>
                                    </label>
                                    <label class="cc-grant-card-field">
                                        <span>Access</span>
                                        <select class="cc-grant-access" name="status[<?php echo $grantId; ?>]" required aria-label="Access for <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php foreach (array('active', 'inactive', 'suspended', 'removed') as $status) { ?>
                                                <option value="<?php echo $status; ?>" <?php echo $current === $status ? 'selected' : ''; ?>><?php echo ucfirst($status); ?></option>
                                            <?php } ?>
                                        </select>
                                    </label>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    <p id="cc-grant-search-empty" class="cc-brand-id-hint" hidden>No applications match this search.</p>
                </div>

                <?php
                $addableModules = array();
                foreach ($modules as $module) {
                    $key = strtolower(trim((string) ($module['module_key'] ?? '')));
                    if ($key === '' || isset($existingModuleKeys[$key])) {
                        continue;
                    }
                    $addableModules[] = $module;
                }
                if ($addableModules) { ?>
                    <div class="cc-field cc-grant-apps cc-grant-add-more">
                        <div class="cc-grant-apps-head">
                            <div>
                                <label>Add more applications</label>
                                <span>Grant-only and employee-directory · ED apps grant as Owner</span>
                            </div>
                        </div>
                        <div class="cc-module-multi" id="cc-role-add-module-list">
                            <?php foreach ($addableModules as $module) {
                                $key = strtolower(trim((string) ($module['module_key'] ?? '')));
                                $label = trim((string) ($module['module_name'] ?? $key));
                                $provisioning = strtolower(trim((string) ($module['access_provisioning'] ?? 'grant_only')));
                                if (!in_array($provisioning, array('grant_only', 'employee_directory'), true)) {
                                    $provisioning = 'grant_only';
                                }
                                $provLabel = $provisioning === 'employee_directory' ? 'Employee directory' : 'Grant only';
                                $logoUrl = !empty($module['logo_path']) && function_exists('control_center_public_url')
                                    ? control_center_public_url($module['logo_path'])
                                    : '';
                                $tone = strtolower(trim((string) ($module['tone'] ?? 'blue')));
                                if (!preg_match('/^[a-z0-9_-]{2,40}$/', $tone)) {
                                    $tone = 'blue';
                                }
                                $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $label), 0, 1));
                                if ($initial === '') {
                                    $initial = 'A';
                                }
                                ?>
                                <label class="cc-module-multi-item<?php echo $provisioning === 'employee_directory' ? ' is-employee-dir' : ''; ?>" data-provisioning="<?php echo htmlspecialchars($provisioning, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="checkbox" class="cc-role-add-module" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" data-provisioning="<?php echo htmlspecialchars($provisioning, ENT_QUOTES, 'UTF-8'); ?>">
                                    <span class="cc-grant-app-logo tone-<?php echo htmlspecialchars($tone, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true">
                                        <?php if ($logoUrl !== '') { ?>
                                            <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                        <?php } else { ?>
                                            <span><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php } ?>
                                    </span>
                                    <span class="cc-grant-app-copy">
                                        <strong><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <em><?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?></em>
                                        <span class="cc-grant-app-meta">
                                            <i class="cc-grant-prov-badge cc-grant-prov-<?php echo htmlspecialchars($provisioning, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($provLabel, ENT_QUOTES, 'UTF-8'); ?></i>
                                        </span>
                                    </span>
                                </label>
                            <?php } ?>
                        </div>
                        <div class="cc-grant-add-grid">
                            <div class="cc-field">
                                <label for="cc-role-add-level">Level for new apps</label>
                                <select id="cc-role-add-level" class="form-control">
                                    <?php foreach ($levelOptions as $item) { ?>
                                        <option value="<?php echo $item; ?>" <?php echo $item === 'viewer' ? 'selected' : ''; ?>><?php echo ucfirst($item); ?></option>
                                    <?php } ?>
                                </select>
                                <p class="cc-brand-id-hint" id="cc-role-add-level-hint">Employee-directory apps are always Owner.</p>
                            </div>
                            <div class="cc-field">
                                <label>Branches for new apps</label>
                                <input type="hidden" id="cc-role-add-branch-hidden" value="[]">
                                <div id="cc-role-add-branch-list" class="cc-branch-check-list">
                                    <?php foreach ($branches as $branch) {
                                        $bId = strtoupper(trim((string) ($branch['id'] ?? '')));
                                        if ($bId === '' || (function_exists('control_center_is_legacy_all_branches') && control_center_is_legacy_all_branches($bId))) {
                                            continue;
                                        }
                                        $bName = trim((string) ($branch['branch_name'] ?? ''));
                                        $bLabel = ($bName !== '' && strcasecmp($bName, $bId) !== 0) ? ($bName . ' · ' . $bId) : $bId;
                                        ?>
                                        <label class="cc-branch-check">
                                            <input type="checkbox" class="cc-role-add-branch-check" value="<?php echo htmlspecialchars($bId, ENT_QUOTES, 'UTF-8'); ?>">
                                            <span><?php echo htmlspecialchars($bLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                        </label>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
                </div>
            <?php } ?>
        </div>
        <div id="cc-role-form-msg" class="cc-form-msg" hidden></div>
    </div>
    <div class="modal-footer cc-mini-footer cc-brand-sheet-actions">
        <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Close</button>
        <?php if ($isAdd) { ?>
            <button type="submit" class="cc-btn cc-btn-primary" id="cc-role-save">Grant access</button>
        <?php } elseif ($canEdit) { ?>
            <button type="submit" class="cc-btn cc-btn-primary" id="cc-role-save">Save access</button>
        <?php } ?>
    </div>
</form>
<script type="text/javascript">
(function ($) {
    if (!$) { return; }
    if (window.ccDebug) {
        window.ccDebug('role_form init', {
            isAdd: <?php echo $isAdd ? 'true' : 'false'; ?>,
            canEdit: <?php echo $canEdit ? 'true' : 'false'; ?>,
            moduleCount: <?php echo (int) count($modules); ?>,
            brandCount: <?php echo (int) count($brands); ?>,
            grantCount: <?php echo (int) count($grants); ?>,
            createUrl: <?php echo json_encode($createAccessUrl); ?>,
            saveUrl: <?php echo json_encode($saveModulesUrl); ?>,
            searchUrl: <?php echo json_encode($searchUsersUrl); ?>
        });
    }
    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('modal-sm modal-lg custom-modal-lg cc-modal-wide cc-modal-brand cc-modal-branch cc-modal-access cc-modal-sub')
        .addClass(<?php echo $isAdd ? "'cc-modal-grant'" : "'cc-modal-grant cc-modal-grant-detail'"; ?>);
    $('#ajaxModal').css('z-index', 20050);
    $('.modal-backdrop').css('z-index', 20040);

    var isAdd = <?php echo $isAdd ? 'true' : 'false'; ?>;
    var canEdit = <?php echo $canEdit ? 'true' : 'false'; ?>;
    var createUrl = <?php echo json_encode($createAccessUrl); ?>;
    var saveUrl = <?php echo json_encode($saveModulesUrl); ?>;
    var searchUrl = <?php echo json_encode($searchUsersUrl); ?>;
    var branchesUrl = <?php echo json_encode($brandBranchesUrl); ?>;
    var grantsUrl = <?php echo json_encode($userModuleGrantsUrl); ?>;
    var redirectUrl = <?php echo json_encode(get_uri('control-center/roles')); ?>;
    var editGridId = <?php echo json_encode($userGrid); ?>;
    var editBrandId = <?php echo json_encode($brandId); ?>;
    function syncRoleBranchHidden() {
        var ids = [];
        $('#cc-role-branch-list .cc-role-branch-check:checked').each(function () {
            var id = String($(this).val() || '').trim().toUpperCase();
            if (id) { ids.push(id); }
        });
        ids.sort();
        $('#cc-role-branch-hidden').val(JSON.stringify(ids));
        return ids;
    }
    function syncRoleAddBranchHidden() {
        var ids = [];
        $('#cc-role-add-branch-list .cc-role-add-branch-check:checked').each(function () {
            var id = String($(this).val() || '').trim().toUpperCase();
            if (id) { ids.push(id); }
        });
        ids.sort();
        $('#cc-role-add-branch-hidden').val(JSON.stringify(ids));
        return ids;
    }
    function syncGrantBranchHidden($list) {
        var ids = [];
        $list.find('.cc-grant-branch-check:checked').each(function () {
            var id = String($(this).val() || '').trim().toUpperCase();
            if (id) { ids.push(id); }
        });
        ids.sort();
        $list.closest('.cc-grant-card-field').find('.cc-grant-branch-hidden').val(JSON.stringify(ids));
        return ids;
    }
    var searchTimer = null;
    var saving = false;
    var grantsRequest = 0;

    function showMsg(text, ok) {
        var $msg = $('#cc-role-form-msg');
        text = String(text || '').replace(/\s+/g, ' ').trim();
        $msg
            .prop('hidden', text === '')
            .text(text)
            .toggleClass('is-ok', !!ok)
            .toggleClass('is-error', !ok)
            .css('color', ok ? '#047857' : '#b91c1c');
        if (window.CCNotify && text && !ok) { window.CCNotify.toast(text, 'error'); }
        if (text !== '' && $msg[0] && $msg[0].scrollIntoView) {
            $msg[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    }

    function ajaxFailMessage(xhr, fallback) {
        var msg = fallback || 'Something went wrong. Please try again.';
        if (!xhr) { return msg; }
        try {
            var j = typeof xhr.responseJSON === 'object' && xhr.responseJSON
                ? xhr.responseJSON
                : JSON.parse(xhr.responseText || '{}');
            if (j && j.message) { return String(j.message); }
        } catch (err) {}
        var raw = String(xhr.responseText || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
        if (raw && raw.length < 280) { return raw; }
        if (xhr.status === 401 || xhr.status === 403) {
            return 'Your session expired or you do not have permission. Sign in again and retry.';
        }
        if (xhr.status === 0) {
            return 'Network error. Check your connection and try again.';
        }
        return msg;
    }

    function formPayload(extra) {
        var data = $.extend({}, extra || {});
        if (window.ccAttachCsrf) { window.ccAttachCsrf(data); }
        return data;
    }

    if (isAdd) {
        function updateAppsCount() {
            var n = $('#cc-role-module-list .cc-role-module-check:checked').length;
            var total = $('#cc-role-module-list .cc-role-module-check').length;
            $('#cc-role-apps-count').text(n + ' selected');
            $('#cc-role-modules-all').prop('checked', total > 0 && n === total);
            $('#cc-role-module-list .cc-role-module-check').each(function () {
                $(this).closest('.cc-grant-mod-item').toggleClass('is-on', this.checked);
            });
        }

        function clearExistingModuleMarks() {
            $('#cc-role-module-list .cc-role-module-check').prop('checked', false);
            $('#cc-grant-existing-hint').prop('hidden', true).text('');
            updateAppsCount();
        }

        function applyExistingModuleMarks(keys, grants, companies, brandId) {
            var lookup = {};
            (keys || []).forEach(function (key) {
                lookup[String(key || '').toLowerCase()] = true;
            });
            $('#cc-role-module-list .cc-role-module-check').each(function () {
                var key = String($(this).val() || '').toLowerCase();
                var has = !!lookup[key];
                $(this).prop('checked', has);
            });
            var hintParts = [];
            if (brandId && keys && keys.length) {
                hintParts.push('Already granted for this brand: ' + keys.join(', ') + '.');
            } else if (brandId) {
                hintParts.push('No application access yet for this brand.');
            }
            if (companies && companies.length) {
                var other = companies.filter(function (c) {
                    return !brandId || String(c.brand_id || '') !== String(brandId);
                });
                if (other.length) {
                    hintParts.push('Also has access on: ' + other.map(function (c) {
                        return c.brand_name || c.brand_id || 'Brand';
                    }).join('; ') + '.');
                }
            }
            if (hintParts.length) {
                $('#cc-grant-existing-hint').prop('hidden', false).text(hintParts.join(' '));
            } else {
                $('#cc-grant-existing-hint').prop('hidden', true).text('');
            }
            if (grants && grants.length) {
                var first = grants[0] || {};
                if (first.access_level) { $('#cc-role-level').val(first.access_level); }
                if (first.access_status && first.access_status !== 'removed') {
                    $('#cc-role-status').val(first.access_status);
                }
            }
            updateAppsCount();
        }

        function syncExistingGrants(preferredBranch) {
            var userId = $.trim($('#cc-role-user-id').val() || '');
            var brandId = $.trim($('#cc-role-brand').val() || '');
            if (!userId) {
                clearExistingModuleMarks();
                return;
            }
            var reqId = ++grantsRequest;
            $.getJSON(grantsUrl, { grid_id: userId, brand_id: brandId }).done(function (res) {
                if (reqId !== grantsRequest) { return; }
                var data = (res && res.data) ? res.data : {};
                applyExistingModuleMarks(data.module_keys || [], data.grants || [], data.companies || [], brandId);
                var branchToSelect = preferredBranch || '';
                if (!branchToSelect && data.grants && data.grants.length) {
                    var shared = String(data.grants[0].branch_id || '');
                    var same = data.grants.every(function (g) {
                        return String(g.branch_id || '') === shared;
                    });
                    if (same) { branchToSelect = shared; }
                }
                if (brandId) {
                    fillBranches(brandId, branchToSelect || '');
                }
            }).fail(function () {
                if (reqId !== grantsRequest) { return; }
                clearExistingModuleMarks();
            });
        }

        // Brand picker (logo + name + search)
        (function paintBrandPick() {
            var $brand = $('#cc-role-brand');
            var $btn = $('#cc-role-brand-btn');
            var $menu = $('#cc-role-brand-menu');
            var $list = $('#cc-role-brand-list');
            var $empty = $('#cc-role-brand-empty');
            var $search = $('#cc-role-brand-search');
            var $logo = $('#cc-role-brand-logo');
            var $name = $('#cc-role-brand-name');
            var $code = $('#cc-role-brand-code');

            function face($opt) {
                var logo = $opt.attr('data-logo') || '';
                var initial = $opt.attr('data-initial') || 'B';
                var label = $opt.attr('data-name') || 'Select brand';
                var code = $opt.attr('data-code') || '';
                $logo.empty();
                if (!$opt.val()) {
                    $logo.append($('<span></span>').text('+'));
                    $name.text('Select brand');
                    $code.attr('hidden', true).text('');
                    return;
                }
                if (logo) {
                    $logo.append($('<img alt="">').attr('src', logo).on('error', function () {
                        $(this).replaceWith($('<span></span>').text(initial));
                    }));
                } else {
                    $logo.append($('<span></span>').text(initial));
                }
                $name.text(label);
                if (code) { $code.text(code).prop('hidden', false); }
                else { $code.attr('hidden', true).text(''); }
            }

            function buildMenu() {
                $list.empty();
                $brand.find('option').each(function () {
                    var $opt = $(this);
                    if (!$opt.val()) { return; }
                    var logo = $opt.attr('data-logo') || '';
                    var initial = $opt.attr('data-initial') || 'B';
                    var label = $opt.attr('data-name') || 'Brand';
                    var code = $opt.attr('data-code') || $opt.val();
                    var $mark = $('<span class="cc-brand-avatar cc-brand-pick-logo"></span>');
                    if (logo) {
                        $mark.append($('<img alt="">').attr('src', logo).on('error', function () {
                            $(this).replaceWith($('<span></span>').text(initial));
                        }));
                    } else {
                        $mark.append($('<span></span>').text(initial));
                    }
                    var $meta = $('<span class="cc-brand-pick-meta"></span>');
                    $meta.append($('<span class="cc-brand-pick-opt-name"></span>').text(label));
                    $meta.append($('<span class="cc-brand-pick-opt-code"></span>').text(code));
                    var $item = $('<button type="button" class="cc-brand-pick-opt" role="option"></button>')
                        .attr('data-value', $opt.val())
                        .attr('data-search', (label + ' ' + code).toLowerCase());
                    if ($opt.is(':selected')) { $item.addClass('is-selected'); }
                    $item.append($mark).append($meta);
                    $list.append($item);
                });
            }

            function filterMenu(q) {
                q = String(q || '').toLowerCase().replace(/\s+/g, ' ').trim();
                var shown = 0;
                $list.find('.cc-brand-pick-opt').each(function () {
                    var ok = !q || String($(this).attr('data-search') || '').indexOf(q) !== -1;
                    $(this).toggle(ok);
                    if (ok) { shown++; }
                });
                $empty.prop('hidden', shown > 0);
            }

            function placeMenu() {
                // Menu is CSS-anchored under .cc-brand-pick (absolute); clear any stale inline coords.
                $menu.css({ top: '', left: '', right: '', width: '' });
            }

            function closeMenu() {
                $menu.prop('hidden', true);
                $btn.attr('aria-expanded', 'false');
            }

            face($brand.find('option:selected'));
            buildMenu();
            $btn.on('click', function () {
                if ($menu.prop('hidden')) {
                    placeMenu();
                    $menu.prop('hidden', false);
                    $btn.attr('aria-expanded', 'true');
                    $search.val('');
                    filterMenu('');
                    setTimeout(function () { $search.trigger('focus'); }, 0);
                } else {
                    closeMenu();
                }
            });
            $search.on('input', function () { filterMenu(this.value); });
            $menu.on('click', '.cc-brand-pick-opt', function () {
                $list.find('.cc-brand-pick-opt').removeClass('is-selected');
                $(this).addClass('is-selected');
                $brand.val($(this).attr('data-value')).trigger('change');
                face($brand.find('option:selected'));
                closeMenu();
            });
            $(document).on('click.ccRoleBrandPick', function (e) {
                if (!$(e.target).closest('#cc-role-brand-pick').length) { closeMenu(); }
            });
            $(window).on('resize.ccRoleBrandPick scroll.ccRoleBrandPick', function () {
                if (!$menu.prop('hidden')) { placeMenu(); }
            });
        })();

        function userInitials(name, email, id) {
            var src = String(name || email || ('U' + id) || 'U').trim();
            var parts = src.replace(/[@._-]+/g, ' ').split(/\s+/).filter(Boolean);
            var out = '';
            parts.forEach(function (p) {
                if (out.length >= 2) { return; }
                out += p.charAt(0).toUpperCase();
            });
            return out || 'U';
        }

        function showUserSearch(show) {
            $('#cc-role-user-search-wrap').prop('hidden', !show);
            $('#cc-role-user-selected').prop('hidden', !!show);
            if (show) {
                setTimeout(function () { $('#cc-role-user-search').trigger('focus'); }, 0);
            }
        }

        function selectUser(u) {
            var id = String(u.grid_id || '');
            if (!id) { return; }
            var name = u.display_name || ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email || id;
            var email = String(u.email || '').trim();
            var meta = (email ? email + ' · ' : '') + id;
            $('#cc-role-user-id').val(id);
            $('#cc-role-user-name').text(name);
            $('#cc-role-user-meta').text(meta);
            $('#cc-role-user-avatar').text(userInitials(name, email, id));
            $('#cc-role-user-search').val('');
            $('#cc-role-user-results').prop('hidden', true).empty();
            showUserSearch(false);
            syncExistingGrants('');
        }

        function clearSelectedUser() {
            $('#cc-role-user-id').val('');
            $('#cc-role-user-name').text('—');
            $('#cc-role-user-meta').text('—');
            $('#cc-role-user-avatar').text('U');
            $('#cc-role-user-search').val('');
            $('#cc-role-user-results').prop('hidden', true).empty();
            clearExistingModuleMarks();
            showUserSearch(true);
        }

        $('#cc-role-user-clear').on('click', function () {
            clearSelectedUser();
        });

        $('#cc-role-user-search').on('input', function () {
            var q = $.trim($(this).val());
            clearTimeout(searchTimer);
            if (q.length < 1) {
                $('#cc-role-user-results').prop('hidden', true).empty();
                return;
            }
            searchTimer = setTimeout(function () {
                $.getJSON(searchUrl, { q: q }).done(function (res) {
                    var rows = (res && res.data && res.data.users) ? res.data.users : [];
                    var $box = $('#cc-role-user-results').empty().prop('hidden', false);
                    if (!rows.length) {
                        $box.html('<div class="cc-user-empty">No users found.</div>');
                        return;
                    }
                    rows.forEach(function (u) {
                        var id = String(u.grid_id || '');
                        var name = u.display_name || ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email || id;
                        var email = String(u.email || '').trim();
                        var $btn = $('<button type="button" class="cc-user-item cc-role-user-item" role="option"/>');
                        var $mark = $('<span class="cc-grant-avatar cc-user-pick-avatar" aria-hidden="true"></span>')
                            .text(userInitials(name, email, id));
                        var $copy = $('<span class="cc-user-pick-copy"></span>');
                        $copy.append($('<strong></strong>').text(name));
                        $copy.append($('<span></span>').text((email ? email + ' · ' : '') + id));
                        $btn.append($mark).append($copy).data('user', u);
                        $box.append($btn);
                    });
                }).fail(function () {
                    $('#cc-role-user-results').empty().prop('hidden', false)
                        .html('<div class="cc-user-empty">Search failed. Try again.</div>');
                });
            }, 220);
        });

        $(document).off('click.ccRoleUser').on('click.ccRoleUser', '#cc-role-user-results .cc-role-user-item', function () {
            selectUser($(this).data('user') || {});
        });

        $(document).on('click.ccRoleUserOutside', function (e) {
            if (!$(e.target).closest('#cc-role-user-search-wrap').length) {
                $('#cc-role-user-results').prop('hidden', true);
            }
        });

        function fillBranches(brandId, selected) {
            var selectedIds = Array.isArray(selected) ? selected : [];
            var $lists = $('#cc-role-branch-list, #cc-role-add-branch-list');
            $lists.empty();
            if (!brandId) {
                syncRoleBranchHidden();
                syncRoleAddBranchHidden();
                return;
            }
            $.getJSON(branchesUrl, { brand_id: brandId }).done(function (res) {
                var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
                rows.forEach(function (b) {
                    var id = String(b.id || '').trim().toUpperCase();
                    if (!id) { return; }
                    var name = String(b.branch_name || '').trim();
                    var label = (name && name.toLowerCase() !== id.toLowerCase()) ? (id + ' - ' + name) : id;
                    var checked = selectedIds.indexOf(id) !== -1;
                    $lists.each(function () {
                        var cls = $(this).attr('id') === 'cc-role-add-branch-list' ? 'cc-role-add-branch-check' : 'cc-role-branch-check';
                        var $label = $('<label class="cc-branch-check"/>');
                        $label.append($('<input type="checkbox"/>').addClass(cls).val(id).prop('checked', checked));
                        $label.append($('<span/>').text(label));
                        $(this).append($label);
                    });
                });
                syncRoleBranchHidden();
                syncRoleAddBranchHidden();
            });
        }

        $('#cc-role-brand').on('change', function () {
            fillBranches($(this).val() || '', []);
            syncExistingGrants('');
        });
        $(document).on('change', '.cc-role-branch-check', syncRoleBranchHidden);
        $(document).on('change', '.cc-role-add-branch-check', syncRoleAddBranchHidden);
        $(document).on('change', '.cc-grant-branch-check', function () {
            syncGrantBranchHidden($(this).closest('.cc-grant-branch-list'));
        });
        $('#cc-role-branch-all').on('click', function () {
            $('#cc-role-branch-list .cc-role-branch-check').prop('checked', true);
            syncRoleBranchHidden();
        });
        $('#cc-role-branch-none').on('click', function () {
            $('#cc-role-branch-list .cc-role-branch-check').prop('checked', false);
            syncRoleBranchHidden();
        });

        $('#cc-role-modules-all').on('change', function () {
            $('#cc-role-module-list .cc-role-module-check').prop('checked', this.checked);
            updateAppsCount();
        });
        $(document).on('change', '#cc-role-module-list .cc-role-module-check', updateAppsCount);
        updateAppsCount();

        $('#cc-role-form').on('submit', function (e) {
            e.preventDefault();
            if (saving) { return; }
            var userId = $.trim($('#cc-role-user-id').val() || '');
            var brandId = $.trim($('#cc-role-brand').val() || '');
            var modules = [];
            $('#cc-role-form input[name="modules[]"]:checked').each(function () {
                modules.push($(this).val());
            });
            if (!userId) {
                showMsg('Please select a person from the search results.', false);
                $('#cc-role-user-search').trigger('focus');
                return;
            }
            if (!brandId) {
                showMsg('Please select a brand before granting access.', false);
                return;
            }
            if (!modules.length) {
                showMsg('Please select at least one software module.', false);
                return;
            }
            if (!syncRoleBranchHidden().length) {
                showMsg('Please select at least one branch.', false);
                return;
            }
            saving = true;
            showMsg('', true);
            var $btn = $('#cc-role-save').prop('disabled', true).text('Granting…');
            var payload = formPayload({
                grid_id: userId,
                brand_id: brandId,
                branch_id: $('#cc-role-branch-hidden').val() || '[]',
                access_level: $('#cc-role-level').val(),
                access_status: $('#cc-role-status').val(),
                replace_modules: '1'
            });
            payload['modules[]'] = modules;
            $.ajax({
                url: createUrl,
                method: 'POST',
                data: $.param(payload, true),
                dataType: 'json'
            }).done(function (res) {
                if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(res); }
                if (res && res.success) {
                    showMsg((res && res.message) ? res.message : 'Access granted successfully.', true);
                    if (window.CCNotify) {
                        window.CCNotify.go(res.redirect || redirectUrl, (res && res.message) ? res.message : 'Access granted successfully.', 'success');
                        return;
                    }
                    window.location = res.redirect || redirectUrl;
                    return;
                }
                saving = false;
                $btn.prop('disabled', false).text('Grant access');
                showMsg((res && res.message) ? res.message : 'Unable to grant access. Please review the form and try again.', false);
            }).fail(function (xhr) {
                saving = false;
                $btn.prop('disabled', false).text('Grant access');
                showMsg(ajaxFailMessage(xhr, 'Unable to grant access. Please try again.'), false);
            });
        });
        return;
    }

    if (!canEdit) { return; }

    $('#cc-grant-search').on('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); }
    }).on('input', function () {
        var q = $.trim($(this).val()).toLowerCase();
        var shown = 0;
        $('#cc-role-form .cc-grant-row').not('.cc-grant-head').each(function () {
            var match = q === '' || $(this).text().toLowerCase().indexOf(q) !== -1;
            $(this).toggle(match);
            if (match) { shown++; }
        });
        $('#cc-grant-search-empty').prop('hidden', q === '' || shown > 0);
    });

    $('#cc-role-form').on('change', '.cc-grant-access', function () {
        $(this).closest('.cc-grant-row').attr('data-access', $(this).val());
    });

    function applyGrantModuleLevel($select) {
        var $card = $select.closest('.cc-grant-card');
        var $option = $select.find('option:selected');
        var provisioning = String($option.data('provisioning') || 'grant_only');
        var label = String($option.data('label') || $option.text() || '');
        $card.attr('data-provisioning', provisioning);
        if (label) {
            $card.find('.cc-grant-card-copy strong').first().text(label);
        }
        var $level = $card.find('.cc-grant-level');
        if (provisioning === 'employee_directory') {
            $level.val('owner');
            $level.find('option').each(function () {
                $(this).prop('disabled', $(this).val() !== 'owner');
            });
        } else {
            $level.find('option').prop('disabled', false);
        }
    }

    $('#cc-role-form').on('change', '.cc-grant-module', function () {
        applyGrantModuleLevel($(this));
    });

    function fillGrantBranches(brandId) {
        var $lists = $('#cc-role-form .cc-grant-branch-list, #cc-role-add-branch-list');
        var remembered = [];
        $lists.each(function () {
            var ids = [];
            $(this).find('input[type="checkbox"]:checked').each(function () {
                var id = String($(this).val() || '').trim().toUpperCase();
                if (id) { ids.push(id); }
            });
            remembered.push(ids);
        });
        if (!brandId) {
            return;
        }
        $.getJSON(branchesUrl, { brand_id: brandId }).done(function (res) {
            var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
            $lists.each(function (idx) {
                var $list = $(this);
                var keep = remembered[idx] || [];
                var keepMap = {};
                keep.forEach(function (id) { keepMap[id] = true; });
                var isAdd = $list.attr('id') === 'cc-role-add-branch-list';
                var cls = isAdd ? 'cc-role-add-branch-check' : 'cc-grant-branch-check';
                $list.empty();
                rows.forEach(function (b) {
                    var id = String(b.id || '').trim().toUpperCase();
                    if (!id) { return; }
                    var name = String(b.branch_name || '').trim();
                    var label = (name && name.toLowerCase() !== id.toLowerCase()) ? (name + ' · ' + id) : id;
                    var $label = $('<label class="cc-branch-check"/>');
                    $label.append($('<input type="checkbox"/>').addClass(cls).val(id).prop('checked', !!keepMap[id]));
                    $label.append($('<span/>').text(label));
                    $list.append($label);
                });
                if (isAdd) {
                    syncRoleAddBranchHidden();
                } else {
                    syncGrantBranchHidden($list);
                }
            });
        }).fail(function () {
            showMsg('Branches for this company could not be loaded. Try the company again.', false);
        });
    }

    $('#cc-role-edit-brand').on('change', function () {
        editBrandId = $(this).val() || editBrandId;
        fillGrantBranches(editBrandId);
    });

    function syncAddLevelHint() {
        var onlyEmployee = true;
        var any = false;
        $('#cc-role-form .cc-role-add-module:checked').each(function () {
            any = true;
            if (String($(this).data('provisioning') || 'grant_only') !== 'employee_directory') {
                onlyEmployee = false;
            }
        });
        var $level = $('#cc-role-add-level');
        if (any && onlyEmployee) {
            $level.val('owner');
            $level.find('option').each(function () {
                $(this).prop('disabled', $(this).val() !== 'owner');
            });
        } else {
            $level.find('option').prop('disabled', false);
        }
    }
    $(document).on('change', '#cc-role-form .cc-role-add-module', syncAddLevelHint);

    function grantExtraModules(done) {
        var modules = [];
        $('#cc-role-form .cc-role-add-module:checked').each(function () {
            modules.push($(this).val());
        });
        if (!modules.length) {
            done(true, null);
            return;
        }
        if (!syncRoleAddBranchHidden().length) {
            done(false, { message: 'Select at least one branch for new apps.' });
            return;
        }
        var extraPayload = formPayload({
            grid_id: editGridId,
            brand_id: $('#cc-role-edit-brand').val() || editBrandId,
            branch_id: $('#cc-role-add-branch-hidden').val() || '[]',
            access_level: $('#cc-role-add-level').val() || 'viewer',
            access_status: 'active',
            replace_modules: '0'
        });
        extraPayload['modules[]'] = modules;
        $.ajax({
            url: createUrl,
            method: 'POST',
            data: $.param(extraPayload, true),
            dataType: 'json'
        }).done(function (res) {
            done(!!(res && res.success), res);
        }).fail(function (xhr) {
            done(false, { message: ajaxFailMessage(xhr, 'The new applications could not be added. Please try again.') });
        });
    }

    $('#cc-role-form').on('submit', function (e) {
        e.preventDefault();
        if (saving) { return; }
        saving = true;
        showMsg('', true);
        var $btn = $('#cc-role-save').prop('disabled', true).text('Saving…');
        var $form = $(this);

        function finishFail(message) {
            saving = false;
            $btn.prop('disabled', false).text('Save access');
            showMsg(message || 'Unable to save access changes. Please try again.', false);
        }

        var grantOk = true;
        $('#cc-role-form .cc-grant-branch-list').each(function () {
            if (!syncGrantBranchHidden($(this)).length) {
                grantOk = false;
            }
        });
        if (!grantOk) {
            finishFail('Each application needs at least one branch.');
            return;
        }
        var saveData = $form.serializeArray();
        if (window.ccAttachCsrf) {
            var csrfObj = window.ccAttachCsrf({});
            Object.keys(csrfObj || {}).forEach(function (k) {
                saveData.push({ name: k, value: csrfObj[k] });
            });
        }
        $.ajax({
            url: saveUrl,
            method: 'POST',
            data: $.param(saveData),
            dataType: 'json'
        }).done(function (res) {
            if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(res); }
            if (!(res && res.success)) {
                finishFail((res && res.message) ? res.message : 'Unable to save access changes. Please try again.');
                return;
            }
            grantExtraModules(function (ok, extraRes) {
                if (!ok) {
                    finishFail(
                        (extraRes && extraRes.message)
                            ? extraRes.message
                            : 'Existing access was saved, but the new applications could not be added. Open Add user access to finish granting them.'
                    );
                    return;
                }
                showMsg((res && res.message) ? res.message : 'Access updated successfully.', true);
                if (window.CCNotify) {
                    window.CCNotify.go(res.redirect || redirectUrl, (res && res.message) ? res.message : 'Access updated successfully.', 'success');
                    return;
                }
                window.location = (res.redirect || redirectUrl);
            });
        }).fail(function (xhr) {
            finishFail(ajaxFailMessage(xhr, 'Unable to save access changes. Please try again.'));
        });
    });
})(window.jQuery);
</script>
