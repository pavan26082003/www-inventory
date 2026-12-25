<?php
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$branches = isset($branches) && is_array($branches) ? $branches : array();
$selectedBrandId = control_center_normalize_brand_id($selectedBrandId ?? '');
$prefillUserId = isset($prefillUserId) ? (int) $prefillUserId : 0;
$isBrandEdit = !empty($brandEdit);
$brandScope = !empty($brandScope) || $isBrandEdit;
$checkedModules = isset($checkedModules) && is_array($checkedModules) ? $checkedModules : array();
$checkedLookup = array();
foreach ($checkedModules as $checkedKey) {
    $checkedLookup[strtolower(trim((string) $checkedKey))] = true;
}
$id = (int) ($row['id'] ?? ($brandEdit['id'] ?? 0));
$currentBrand = control_center_normalize_brand_id(
    $selectedBrandId !== '' ? $selectedBrandId : ($row['brand_id'] ?? ($brandEdit['brand_id'] ?? ''))
);
$currentLevel = (string) ($row['access_level'] ?? 'viewer');
if ($currentLevel === '') {
    $currentLevel = 'viewer';
}
$currentStatus = strtolower(trim((string) ($row['access_status'] ?? 'active')));
if ($currentStatus === 'suspended') {
    $currentStatus = 'disabled';
}
if (!in_array($currentStatus, array('active', 'inactive', 'disabled'), true)) {
    $currentStatus = 'active';
}
$statusOptions = array('active', 'inactive', 'disabled');
$currentUserId = (int) ($row['user_id'] ?? ($prefillUserId ?? 0));
$userLabel = '';
if ($currentUserId > 0) {
    $userLabel = function_exists('control_center_user_display_label')
        ? control_center_user_display_label($row, $currentUserId)
        : trim((string) ($row['display_name'] ?? trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))));
    if ($userLabel === '') {
        $userLabel = control_center_grid_id_for_user($currentUserId) ?: 'Unmapped user';
    }
    $email = trim((string) ($row['email'] ?? ''));
    if ($email !== '' && strcasecmp($userLabel, $email) !== 0) {
        $userLabel .= ' · ' . $email;
    }
}
$currentGridId = trim((string) ($row['grid_id'] ?? ''));
if ($currentGridId === '' && $currentUserId > 0) {
    $currentGridId = (string) control_center_grid_id_for_user($currentUserId);
}
$levels = control_center_access_levels();
$brandLocked = $brandScope && $currentBrand !== '' && !empty($brandEdit['brand_id']);
$checkedCount = count($checkedLookup);
$moduleTotal = count($modules);
$currentBranchIds = function_exists('control_center_decode_branch_ids')
    ? control_center_decode_branch_ids($row['branch_id'] ?? ($brandEdit['branch_id'] ?? '[]'))
    : array();
$currentBranchJson = function_exists('control_center_encode_branch_ids')
    ? control_center_encode_branch_ids($currentBranchIds)
    : '[]';
$selectedBranchLookup = array_fill_keys($currentBranchIds, true);
$branchesUrl = isset($brandBranchesUrl) ? $brandBranchesUrl : get_uri('api/v1/control-center/brand-branches');
?>

<?php echo form_open(get_uri('api/v1/control-center/save-user-access'), array(
    'id' => 'cc-access-form',
    'class' => 'general-form cc-mini-form cc-access-form cc-grant-pro',
    'role' => 'form',
)); ?>
<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
<input type="hidden" name="replace_modules" value="1">
<?php if ($brandScope) { ?>
<input type="hidden" name="brand_scope" value="1">
<?php } ?>
<input type="hidden" name="grid_id" id="cc-access-user-id" value="<?php echo htmlspecialchars($currentGridId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $brandScope ? '' : 'required'; ?>>
<input type="hidden" name="module_levels" id="cc-access-module-levels" value="">
<input type="hidden" name="module_permissions" id="cc-access-module-permissions" value="">
<input type="hidden" name="branch_id" id="cc-access-branch-hidden" value="<?php echo htmlspecialchars($currentBranchJson, ENT_QUOTES, 'UTF-8'); ?>">

<div class="modal-body clearfix">
    <div class="cc-grant-pro-stack">
        <p class="cc-grant-pro-lead">
            <?php echo $brandScope
                ? 'Grant modules for a brand and branch. One access row stores every selected module.'
                : 'Grant a person access to one brand. Multiple modules are saved in a single access record.'; ?>
        </p>

        <?php if (!$brandScope) { ?>
        <div class="cc-field cc-grant-user-pick">
            <label for="cc-access-user-search">Grid ID <span class="text-danger">*</span></label>
            <div class="cc-user-pick">
                <div class="cc-user-pick-search">
                    <input type="search" id="cc-access-user-search" class="form-control" placeholder="Search name, email, or grid ID"
                           value="<?php echo htmlspecialchars($userLabel, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                    <div id="cc-access-user-results" class="cc-user-results" style="display:none;" role="listbox"></div>
                </div>
            </div>
        </div>
        <?php } ?>

        <div class="cc-field">
            <label>Brand <span class="text-danger">*</span></label>
            <select name="brand_id" id="cc-access-brand" class="cc-grant-brand-native" <?php echo $brandLocked ? 'disabled' : 'required'; ?>>
                <option value="">Select brand</option>
                <?php foreach ($brands as $b) {
                    $optionBrand = control_center_normalize_brand_id($b['brand_code'] ?? ($b['brand_id'] ?? ($b['id'] ?? '')));
                    if ($optionBrand === '' || ctype_digit($optionBrand)) {
                        continue;
                    }
                    $brandName = function_exists('control_center_clean_label')
                        ? control_center_clean_label($b['brand_name'] ?? ($b['name'] ?? ''))
                        : trim((string) ($b['brand_name'] ?? ($b['name'] ?? '')));
                    if ($brandName === '') {
                        $brandName = $optionBrand;
                    }
                    $logo = function_exists('control_center_brand_logo_url')
                        ? control_center_brand_logo_url((string) ($b['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($b) : '')
                        : '';
                    $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $brandName), 0, 1));
                    if ($initial === '') {
                        $initial = 'B';
                    }
                    $selected = ($optionBrand === $currentBrand);
                    ?>
                    <option value="<?php echo htmlspecialchars($optionBrand, ENT_QUOTES, 'UTF-8'); ?>"
                            data-logo="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>"
                            data-initial="<?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>"
                            data-name="<?php echo htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8'); ?>"
                            data-code="<?php echo htmlspecialchars($optionBrand, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo $selected ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($brandName . ' · ' . $optionBrand, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php } ?>
            </select>
            <?php if ($brandLocked) { ?>
                <input type="hidden" name="brand_id" value="<?php echo htmlspecialchars($currentBrand, ENT_QUOTES, 'UTF-8'); ?>">
            <?php } ?>
            <div class="cc-brand-pick <?php echo $brandLocked ? 'is-locked' : ''; ?>" id="cc-access-brand-pick">
                <button type="button" class="cc-brand-pick-btn" id="cc-access-brand-btn" <?php echo $brandLocked ? 'disabled' : ''; ?> aria-haspopup="listbox" aria-expanded="false">
                    <span class="cc-brand-avatar cc-brand-pick-logo" id="cc-access-brand-logo"><span>B</span></span>
                    <span class="cc-brand-pick-copy">
                        <span class="cc-brand-pick-name" id="cc-access-brand-name">Select brand</span>
                        <span class="cc-brand-pick-code" id="cc-access-brand-code" hidden></span>
                    </span>
                    <span class="cc-brand-pick-caret" aria-hidden="true"></span>
                </button>
                <div class="cc-brand-pick-menu" id="cc-access-brand-menu" hidden role="listbox">
                    <div class="cc-brand-pick-search-wrap">
                        <input type="search" class="cc-brand-pick-search" id="cc-access-brand-search" placeholder="Search brands…" autocomplete="off">
                    </div>
                    <div class="cc-brand-pick-list" id="cc-access-brand-list"></div>
                    <p class="cc-brand-pick-empty" id="cc-access-brand-empty" hidden>No brands match</p>
                </div>
            </div>
        </div>

        <div class="cc-field">
            <label>Branches <span class="text-danger">*</span></label>
            <div class="cc-branch-check-toolbar">
                <button type="button" class="cc-link" id="cc-access-branch-all">Select all</button>
                <button type="button" class="cc-link" id="cc-access-branch-none">Clear</button>
            </div>
            <div id="cc-access-branch-list" class="cc-branch-check-list">
                <?php
                $branchOptions = 0;
                foreach ($branches as $branch) {
                    $bId = strtoupper(trim((string) ($branch['id'] ?? '')));
                    if ($bId === '' || (function_exists('control_center_is_legacy_all_branches') && control_center_is_legacy_all_branches($bId))) {
                        continue;
                    }
                    $branchOptions++;
                    $bName = trim((string) ($branch['branch_name'] ?? ''));
                    $bCode = trim((string) ($branch['branch_code'] ?? ''));
                    $label = $bName !== '' ? $bName : $bId;
                    if ($bCode !== '' && $bCode !== $bId) {
                        $label .= ' · ' . $bCode;
                    }
                    $checked = isset($selectedBranchLookup[$bId]);
                    ?>
                    <label class="cc-branch-check">
                        <input type="checkbox" class="cc-access-branch-check" value="<?php echo htmlspecialchars($bId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $checked ? 'checked' : ''; ?>>
                        <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                    </label>
                <?php } ?>
                <?php if ($branchOptions === 0) { ?>
                    <p class="cc-brand-id-hint" id="cc-access-branch-empty">No branches for this brand. Add a branch before granting access.</p>
                <?php } ?>
            </div>
        </div>

        <div class="cc-field">
            <div class="cc-grant-mod-head">
                <label>Software modules <span class="text-danger">*</span></label>
                <label class="cc-grant-all-check">
                    <input type="checkbox" id="cc-access-modules-all" <?php echo ($moduleTotal > 0 && $checkedCount === $moduleTotal) ? 'checked' : ''; ?>>
                    <span>All</span>
                </label>
            </div>
            <div class="cc-grant-mod-grid" id="cc-access-apps">
                <?php if (!$modules) { ?>
                    <p class="cc-brand-id-hint">No modules in catalogue.</p>
                <?php } else {
                    foreach ($modules as $m) {
                        $key = strtolower(trim((string) ($m['module_key'] ?? '')));
                        if ($key === '') {
                            continue;
                        }
                        $name = trim((string) ($m['module_name'] ?? $key));
                        $logo = !empty($m['logo_path']) ? control_center_public_url($m['logo_path']) : '';
                        $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 1));
                        if ($initial === '') {
                            $initial = 'M';
                        }
                        $on = isset($checkedLookup[$key]);
                        ?>
                        <label class="cc-grant-mod-item<?php echo $on ? ' is-on' : ''; ?>">
                            <input type="checkbox" class="cc-access-module-check" name="modules[]" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $on ? 'checked' : ''; ?>>
                            <span class="cc-grant-mod-logo" aria-hidden="true">
                                <?php if ($logo !== '') { ?>
                                    <img src="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                <?php } else { ?>
                                    <span><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php } ?>
                            </span>
                            <span class="cc-grant-mod-copy">
                                <strong><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></strong>
                            </span>
                        </label>
                    <?php }
                } ?>
            </div>
            <p class="cc-brand-id-hint" id="cc-access-apps-count"><?php echo (int) $checkedCount; ?> selected · stored in module_access</p>
        </div>

        <?php if ($brandScope) { ?>
        <div class="cc-field">
            <label for="cc-access-status">Status <span class="text-danger">*</span></label>
            <select name="access_status" id="cc-access-status" class="form-control" required>
                <?php foreach ($statusOptions as $st) { ?>
                    <option value="<?php echo $st; ?>" <?php echo $currentStatus === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                <?php } ?>
            </select>
            <input type="hidden" name="access_level" id="cc-access-default-level" value="viewer">
        </div>
        <?php } else { ?>
        <div class="cc-grant-pro-row">
            <div class="cc-field">
                <label for="cc-access-default-level">Access level <span class="text-danger">*</span></label>
                <select name="access_level" id="cc-access-default-level" class="form-control" required>
                    <?php foreach ($levels as $lv) { ?>
                        <option value="<?php echo htmlspecialchars($lv, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $currentLevel === $lv ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst($lv), ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="cc-field">
                <label for="cc-access-status">Status <span class="text-danger">*</span></label>
                <select name="access_status" id="cc-access-status" class="form-control" required>
                    <?php foreach ($statusOptions as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo $currentStatus === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>
        <?php } ?>
    </div>
</div>

<div class="modal-footer cc-mini-footer">
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="cc-btn cc-btn-primary"><?php echo $id > 0 ? 'Update access' : 'Grant access'; ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
(function ($) {
    if (!$) { return; }
    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('custom-modal-lg cc-modal-wide cc-modal-brand cc-modal-branch').addClass('cc-modal-access');

    var searchUrl = <?php echo json_encode(get_uri('api/v1/control-center/search-users')); ?>;
    var branchesUrl = <?php echo json_encode($branchesUrl); ?>;
    var initialBranchIds = <?php echo json_encode(array_values($currentBranchIds)); ?>;
    var isBrandScope = <?php echo $brandScope ? 'true' : 'false'; ?>;
    var brandLocked = <?php echo $brandLocked ? 'true' : 'false'; ?>;
    var searchTimer = null;

    function decodeBranchIds(value) {
        if (Array.isArray(value)) {
            return value.map(function (item) { return String(item || '').trim().toUpperCase(); })
                .filter(Boolean);
        }
        var raw = String(value || '').trim();
        if (!raw) { return []; }
        if (raw.charAt(0) === '[') {
            try {
                var parsed = JSON.parse(raw);
                return Array.isArray(parsed) ? decodeBranchIds(parsed) : [];
            } catch (err) { return []; }
        }
        return [raw.toUpperCase()];
    }

    function syncBranchHidden() {
        var ids = [];
        $('.cc-access-branch-check:checked').each(function () {
            var id = String($(this).val() || '').trim().toUpperCase();
            if (id) { ids.push(id); }
        });
        ids.sort();
        $('#cc-access-branch-hidden').val(JSON.stringify(ids));
        return ids;
    }

    function updateAppsCount() {
        var n = $('.cc-access-module-check:checked').length;
        var total = $('.cc-access-module-check').length;
        $('#cc-access-apps-count').text(n + ' selected · stored in module_access');
        $('#cc-access-modules-all').prop('checked', total > 0 && n === total);
        $('.cc-access-module-check').each(function () {
            $(this).closest('.cc-grant-mod-item').toggleClass('is-on', this.checked);
        });
    }

    function fillBranches(brandId, selected) {
        var selectedIds = decodeBranchIds(selected);
        var $list = $('#cc-access-branch-list').empty();
        if (!brandId) {
            $list.html('<p class="cc-brand-id-hint">Select a brand to load branches.</p>');
            syncBranchHidden();
            return;
        }
        $.getJSON(branchesUrl, { brand_id: brandId }).done(function (res) {
            var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
            if (!rows.length) {
                $list.html('<p class="cc-brand-id-hint">No branches for this brand. Add a branch before granting access.</p>');
                syncBranchHidden();
                return;
            }
            rows.forEach(function (b) {
                var id = String(b.id || '').trim().toUpperCase();
                if (!id) { return; }
                var name = b.branch_name || b.branch_code || id;
                if (b.branch_code && b.branch_code !== id && b.branch_name) {
                    name = b.branch_name + ' · ' + b.branch_code;
                }
                var checked = selectedIds.indexOf(id) !== -1;
                var $label = $('<label class="cc-branch-check"/>');
                $label.append($('<input type="checkbox" class="cc-access-branch-check"/>').val(id).prop('checked', checked));
                $label.append($('<span/>').text(name));
                $list.append($label);
            });
            syncBranchHidden();
        }).fail(function () {
            $list.html('<p class="cc-brand-id-hint">Unable to load branches.</p>');
            syncBranchHidden();
        });
    }

    // Brand picker (logo + name + search)
    (function paintBrandPick() {
        var $brand = $('#cc-access-brand');
        var $btn = $('#cc-access-brand-btn');
        var $menu = $('#cc-access-brand-menu');
        var $list = $('#cc-access-brand-list');
        var $empty = $('#cc-access-brand-empty');
        var $search = $('#cc-access-brand-search');
        var $logo = $('#cc-access-brand-logo');
        var $name = $('#cc-access-brand-name');
        var $code = $('#cc-access-brand-code');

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
        if (brandLocked) { return; }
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
        $(document).on('click.ccAccessBrandPick', function (e) {
            if (!$(e.target).closest('#cc-access-brand-pick').length) { closeMenu(); }
        });
        $(window).on('resize.ccAccessBrandPick scroll.ccAccessBrandPick', function () {
            if (!$menu.prop('hidden')) { placeMenu(); }
        });
    })();

    $('#cc-access-brand').on('change', function () {
        fillBranches($(this).val() || '', []);
    });
    $(document).on('change', '.cc-access-branch-check', syncBranchHidden);
    $('#cc-access-branch-all').on('click', function () {
        $('.cc-access-branch-check').prop('checked', true);
        syncBranchHidden();
    });
    $('#cc-access-branch-none').on('click', function () {
        $('.cc-access-branch-check').prop('checked', false);
        syncBranchHidden();
    });

    $('#cc-access-modules-all').on('change', function () {
        $('.cc-access-module-check').prop('checked', this.checked);
        updateAppsCount();
    });
    $(document).on('change', '.cc-access-module-check', updateAppsCount);

    if (!isBrandScope) {
        $('#cc-access-user-search').on('input', function () {
            var q = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                $.getJSON(searchUrl, { q: q }).done(function (res) {
                    var rows = (res && res.data && res.data.users) ? res.data.users : [];
                    var $box = $('#cc-access-user-results').empty().show();
                    if (!rows.length) {
                        $box.html('<div class="cc-user-empty">No users found.</div>');
                        return;
                    }
                    rows.forEach(function (u) {
                        var label = (u.display_name || ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email || u.grid_id || '');
                        if (u.email && label !== u.email) { label += ' · ' + u.email; }
                        if (u.grid_id) { label += ' · ' + u.grid_id; }
                        $box.append($('<button type="button" class="cc-user-item"/>').text(label).data('id', u.grid_id).data('label', label));
                    });
                });
            }, 250);
        });
        $(document).on('click', '.cc-user-item', function () {
            $('#cc-access-user-id').val($(this).data('id'));
            $('#cc-access-user-search').val($(this).data('label'));
            $('#cc-access-user-results').hide().empty();
        });
    }

    $('#cc-access-form').on('submit', function () {
        syncBranchHidden();
        var levelsMap = {};
        var level = $('#cc-access-default-level').val() || 'viewer';
        $('.cc-access-module-check:checked').each(function () {
            levelsMap[String($(this).val())] = level;
        });
        $('#cc-access-module-levels').val(JSON.stringify(levelsMap));
        $('#cc-access-module-permissions').val('{}');
        if (!$('.cc-access-module-check:checked').length) {
            window.CCNotify.toast('Select at least one software module.', 'error');
            return false;
        }
        if (!isBrandScope && !$('#cc-access-user-id').val()) {
            window.CCNotify.toast('Select a user.', 'error');
            return false;
        }
        if (!$('#cc-access-brand').val() && !brandLocked) {
            window.CCNotify.toast('Select a brand.', 'error');
            return false;
        }
        if (!syncBranchHidden().length) {
            window.CCNotify.toast('Select at least one branch.', 'error');
            return false;
        }
    });

    $("#cc-access-form").appForm({
        onAjaxSuccess: function (result) {
            if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(result); }
        },
        onSuccess: function (result) {
            if (window.CCNotify && result && result.message) {
                window.CCNotify.toast(result.message, 'success');
            }
            if (result.redirect) {
                window.location = result.redirect;
                return;
            }
            location.reload();
        },
        onError: function (result) {
            var msg = (result && result.message)
                ? String(result.message)
                : 'Unable to save access. Please review the form and try again.';
            if (window.CCNotify) {
                window.CCNotify.toast(msg, 'error');
            }
            return true; // also keep appAlert in modal body
        }
    });

    if ($('#cc-access-brand').val()) {
        fillBranches($('#cc-access-brand').val(), initialBranchIds);
    } else {
        syncBranchHidden();
    }
    updateAppsCount();
    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
