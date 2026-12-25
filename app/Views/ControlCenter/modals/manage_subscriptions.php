<?php
$subscription = isset($subscription) && is_array($subscription) ? $subscription : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$branches = isset($branches) && is_array($branches) ? $branches : array();
$plans = isset($plans) && is_array($plans) ? $plans : control_center_subscription_plans();
$selectedBrandId = control_center_normalize_brand_id($selectedBrandId ?? '');
$isEdit = !empty($subscription['id']);
$id = (int) ($subscription['id'] ?? 0);
$currentBrand = $isEdit ? control_center_normalize_brand_id($subscription['brand_id'] ?? '') : control_center_normalize_brand_id($selectedBrandId);
$currentBranchIds = $isEdit && function_exists('control_center_decode_branch_ids')
    ? control_center_decode_branch_ids($subscription['branch_id'] ?? '[]')
    : array();
$currentBranchJson = function_exists('control_center_encode_branch_ids')
    ? control_center_encode_branch_ids($currentBranchIds)
    : '[]';
$selectedBranchLookup = array_fill_keys($currentBranchIds, true);
$currentStatus = $isEdit ? (string) ($subscription['subscription_status'] ?? 'active') : 'active';
$currentPlan = $isEdit ? control_center_resolve_plan_code($subscription) : '';
$entryByModule = array();
if (!empty($subscription['module_plan_entries']) && is_array($subscription['module_plan_entries'])) {
    foreach ($subscription['module_plan_entries'] as $entry) {
        $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
        if ($mk !== '') {
            $entryByModule[$mk] = $entry;
        }
    }
}
$currentModules = array_keys($entryByModule);
$currentModuleLookup = array();
foreach ($currentModules as $mk) {
    $currentModuleLookup[strtolower(trim((string) $mk))] = true;
}
$moduleCheckedCount = count($currentModuleLookup);
$moduleTotal = count($modules);
$planDefaults = isset($plans[$currentPlan]['defaults']) ? $plans[$currentPlan]['defaults'] : array();
$durationDays = (int) ($subscription['duration_days'] ?? ($planDefaults['duration_days'] ?? 30));
$expiresAtValue = '';
if (!empty($subscription['expires_at'])) {
    $expiresTs = strtotime((string) $subscription['expires_at']);
    if ($expiresTs !== false) {
        $expiresAtValue = date('Y-m-d\TH:i', $expiresTs);
    }
}
$modalTitle = $isEdit ? 'Edit subscription' : 'Add subscription';
$brandBranchesUrl = get_uri('api/v1/control-center/brand-branches');
$availableModulesUrl = get_uri('api/v1/control-center/brand-available-modules');
$keepModulesCsv = implode(',', $currentModules);
?>

<?php echo form_open(get_uri('api/v1/control-center/save-subscription'), array('id' => 'cc-manage-sub-form', 'class' => 'general-form cc-grant-pro', 'role' => 'form')); ?>
<input type="hidden" name="id" value="<?php echo $id; ?>">

<div class="modal-body clearfix">
    <div class="cc-sub-edit">
        <p class="cc-sub-edit-lead">
            Pick a brand, select one or more branches, then choose modules from Access for that scope.
        </p>

        <section class="cc-sub-edit-section">
            <div class="cc-sub-edit-section-head">
                <h3>Scope</h3>
                <span>Brand · branch · modules from Access</span>
            </div>
            <div class="cc-sub-edit-grid">
                <div class="cc-sub-field cc-sub-field-full">
                    <label>Brand <span class="text-danger">*</span></label>
                    <select name="brand_id" id="cc-manage-brand" class="cc-grant-brand-native" required>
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
                            $selected = ($optionBrand === $currentBrand)
                                || control_center_normalize_brand_id($currentBrand) === control_center_normalize_brand_id($b['id'] ?? '');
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
                    <div class="cc-brand-pick" id="cc-manage-brand-pick">
                        <button type="button" class="cc-brand-pick-btn" id="cc-manage-brand-btn" aria-haspopup="listbox" aria-expanded="false">
                            <span class="cc-brand-avatar cc-brand-pick-logo" id="cc-manage-brand-logo"><span>B</span></span>
                            <span class="cc-brand-pick-copy">
                                <span class="cc-brand-pick-name" id="cc-manage-brand-name">Select brand</span>
                                <span class="cc-brand-pick-code" id="cc-manage-brand-code" hidden></span>
                            </span>
                            <span class="cc-brand-pick-caret" aria-hidden="true"></span>
                        </button>
                        <div class="cc-brand-pick-menu" id="cc-manage-brand-menu" hidden role="listbox">
                            <div class="cc-brand-pick-search-wrap">
                                <input type="search" class="cc-brand-pick-search" id="cc-manage-brand-search" placeholder="Search brands…" autocomplete="off">
                            </div>
                            <div class="cc-brand-pick-list" id="cc-manage-brand-list"></div>
                            <p class="cc-brand-pick-empty" id="cc-manage-brand-empty" hidden>No brands match</p>
                        </div>
                    </div>
                </div>

                <div class="cc-sub-field cc-sub-field-full">
                    <label>Branches <span class="text-danger">*</span></label>
                    <input type="hidden" name="branch_id" id="cc-manage-branch-hidden" value="<?php echo htmlspecialchars($currentBranchJson, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="cc-branch-check-toolbar">
                        <button type="button" class="cc-link" id="cc-manage-branch-all">Select all</button>
                        <button type="button" class="cc-link" id="cc-manage-branch-none">Clear</button>
                    </div>
                    <div id="cc-manage-branch-list" class="cc-branch-check-list">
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
                            if ($bName !== '' && strcasecmp($bName, $bId) !== 0) {
                                $label = $bId . ' - ' . $bName;
                            } elseif ($bCode !== '' && strcasecmp($bCode, $bId) !== 0) {
                                $label = $bId . ' - ' . $bCode;
                            } else {
                                $label = $bId;
                            }
                            $checked = isset($selectedBranchLookup[$bId]);
                            ?>
                            <label class="cc-branch-check">
                                <input type="checkbox" class="cc-manage-branch-check" value="<?php echo htmlspecialchars($bId, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $checked ? 'checked' : ''; ?>>
                                <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                        <?php } ?>
                        <?php if ($branchOptions === 0) { ?>
                            <p class="cc-brand-id-hint">Select a brand to load branches.</p>
                        <?php } ?>
                    </div>
                    <small>Selected branches are stored as a JSON list. At least one is required.</small>
                </div>

                <div class="cc-sub-field cc-sub-field-full">
                    <div class="cc-grant-mod-head">
                        <label>Software modules <span class="text-danger">*</span></label>
                        <label class="cc-grant-all-check">
                            <input type="checkbox" id="cc-manage-modules-all" <?php echo ($moduleTotal > 0 && $moduleCheckedCount === $moduleTotal) ? 'checked' : ''; ?>>
                            <span>All</span>
                        </label>
                    </div>
                    <input type="hidden" name="module_plan_status" id="cc-manage-module-plan-status" value="">
                    <div class="cc-grant-mod-grid" id="cc-manage-modules">
                        <?php if ($currentBrand === '') { ?>
                            <p class="cc-brand-id-hint" id="cc-manage-module-hint">Select a brand to load modules from Access.</p>
                        <?php } elseif (!$modules) { ?>
                            <p class="cc-brand-id-hint" id="cc-manage-module-hint">No modules in Access for this brand/branch yet. Grant Access first.</p>
                        <?php } else {
                            foreach ($modules as $m) {
                                $key = strtolower(trim((string) ($m['module_key'] ?? '')));
                                if ($key === '') {
                                    continue;
                                }
                                $name = trim((string) ($m['module_name'] ?? $key));
                                $on = isset($currentModuleLookup[$key]);
                                $entryPlan = strtolower((string) (($entryByModule[$key]['plan'] ?? $currentPlan)));
                                $entryStatus = strtolower((string) (($entryByModule[$key]['status'] ?? $currentStatus)));
                                $logo = '';
                                if (!empty($m['logo_url'])) {
                                    $logo = (string) $m['logo_url'];
                                } elseif (!empty($m['logo_path']) && function_exists('control_center_public_url')) {
                                    $logo = control_center_public_url($m['logo_path']);
                                }
                                $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 1));
                                if ($initial === '') {
                                    $initial = 'M';
                                }
                                ?>
                                <label class="cc-grant-mod-item<?php echo $on ? ' is-on' : ''; ?>">
                                    <input type="checkbox" class="cc-manage-module-check" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"
                                           <?php echo $on ? 'checked' : ''; ?>
                                           data-plan="<?php echo htmlspecialchars($entryPlan !== '' ? $entryPlan : 'pro', ENT_QUOTES, 'UTF-8'); ?>"
                                           data-status="<?php echo htmlspecialchars($entryStatus !== '' ? $entryStatus : 'active', ENT_QUOTES, 'UTF-8'); ?>">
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
                    <small id="cc-manage-module-hint">Modules come from factor_db2.access for the selected brand / branch.</small>
                </div>
            </div>
        </section>

        <section class="cc-sub-edit-section">
            <div class="cc-sub-edit-section-head">
                <h3>Plan</h3>
                <span>Plan, status, and period</span>
            </div>
            <div class="cc-sub-edit-grid">
                <div class="cc-sub-field">
                    <label for="cc-manage-plan">Subscription plan <span class="text-danger">*</span></label>
                    <select name="plan_code" id="cc-manage-plan" class="form-control" required>
                        <option value="">Select plan</option>
                        <?php foreach ($plans as $code => $plan) { ?>
                            <option value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $currentPlan === $code ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($plan['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="cc-sub-field">
                    <label for="cc-manage-status">Status <span class="text-danger">*</span></label>
                    <select name="subscription_status" id="cc-manage-status" class="form-control" required>
                        <?php foreach (array('active', 'inactive', 'suspended', 'expired', 'trial') as $st) { ?>
                            <option value="<?php echo $st; ?>" <?php echo $currentStatus === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="cc-sub-field cc-sub-field-full">
                    <label for="cc-manage-expires">Expires at</label>
                    <input type="datetime-local" name="expires_at" id="cc-manage-expires" class="form-control"
                           value="<?php echo htmlspecialchars($expiresAtValue, ENT_QUOTES, 'UTF-8'); ?>">
                    <small>Leave empty to set from the plan duration (<?php echo (int) $durationDays; ?> days).</small>
                </div>
            </div>
        </section>
    </div>
</div>

<div class="modal-footer cc-mini-footer">
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="cc-btn cc-btn-primary">Save subscription</button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
(function ($) {
    if (!$) { return; }

    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('modal-sm modal-lg custom-modal-lg cc-modal-brand cc-modal-branch').addClass('modal-lg cc-modal-sub');
    $('#ajaxModalTitle').text(<?php echo json_encode($modalTitle); ?>);
    var branchesUrl = <?php echo json_encode($brandBranchesUrl); ?>;
    var modulesUrl = <?php echo json_encode($availableModulesUrl); ?>;
    var initialBranchIds = <?php echo json_encode(array_values($currentBranchIds)); ?>;
    var keepModulesCsv = <?php echo json_encode($keepModulesCsv); ?>;
    var isEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;

    function pad2(n) { return (n < 10 ? '0' : '') + n; }
    function toLocalInput(dateObj) {
        return dateObj.getFullYear()
            + '-' + pad2(dateObj.getMonth() + 1)
            + '-' + pad2(dateObj.getDate())
            + 'T' + pad2(dateObj.getHours())
            + ':' + pad2(dateObj.getMinutes());
    }
    function applyPlanExpiry(planCode) {
        var planMap = <?php echo json_encode($plans); ?>;
        var plan = planMap[planCode];
        if (!plan) { return; }
        if (plan.status) {
            $('#cc-manage-status').val(plan.status);
        }
        var days = 30;
        if (plan.defaults && plan.defaults.duration_days) {
            days = parseInt(plan.defaults.duration_days, 10) || 30;
        }
        var next = new Date();
        next.setDate(next.getDate() + days);
        $('#cc-manage-expires').val(toLocalInput(next));
        $('#cc-manage-expires').closest('.cc-sub-field').find('small')
            .text('Leave empty to set from the plan duration (' + days + ' days).');
    }

    var existingSelectedMap = {};
    <?php foreach ($entryByModule as $mk => $entry) { ?>
    existingSelectedMap[<?php echo json_encode($mk); ?>] = {
        plan: <?php echo json_encode((string) ($entry['plan'] ?? ($currentPlan ?: 'pro'))); ?>,
        status: <?php echo json_encode((string) ($entry['status'] ?? ($currentStatus ?: 'active'))); ?>
    };
    <?php } ?>

    function updateModuleChecks() {
        var n = $('.cc-manage-module-check:checked').length;
        var total = $('.cc-manage-module-check').length;
        $('#cc-manage-modules-all').prop('checked', total > 0 && n === total);
        $('.cc-manage-module-check').each(function () {
            $(this).closest('.cc-grant-mod-item').toggleClass('is-on', this.checked);
        });
    }

    function buildModulePlanStatus() {
        var entries = [];
        var sharedPlan = $('#cc-manage-plan').val() || 'pro';
        var sharedStatus = $('#cc-manage-status').val() || 'active';
        $('.cc-manage-module-check:checked').each(function () {
            var key = String($(this).val() || '');
            if (!key) { return; }
            entries.push({
                module_key: key,
                plan: sharedPlan,
                status: sharedStatus
            });
        });
        $('#cc-manage-module-plan-status').val(JSON.stringify(entries));
        return entries;
    }

    function renderModules(rows, selectedMap) {
        var $box = $('#cc-manage-modules').empty();
        if (!rows.length) {
            $box.html('<p class="cc-brand-id-hint" id="cc-manage-module-hint">No modules in Access for this brand/branch yet. Grant Access first.</p>');
            updateModuleChecks();
            return;
        }
        rows.forEach(function (m) {
            var key = String(m.module_key || '').toLowerCase();
            if (!key) { return; }
            var label = m.module_name || key;
            var on = !!(selectedMap && selectedMap[key]);
            var plan = (selectedMap && selectedMap[key] && selectedMap[key].plan) || $('#cc-manage-plan').val() || 'pro';
            var status = (selectedMap && selectedMap[key] && selectedMap[key].status) || $('#cc-manage-status').val() || 'active';
            var logo = m.logo_url || '';
            var initial = (label.replace(/[^A-Za-z0-9]/g, '').charAt(0) || 'M').toUpperCase();
            var $item = $('<label class="cc-grant-mod-item"/>').toggleClass('is-on', on);
            var $input = $('<input type="checkbox" class="cc-manage-module-check"/>')
                .val(key)
                .prop('checked', on)
                .attr('data-plan', plan)
                .attr('data-status', status);
            var $logo = $('<span class="cc-grant-mod-logo" aria-hidden="true"></span>');
            if (logo) {
                $logo.append($('<img alt="">').attr('src', logo).on('error', function () {
                    $(this).replaceWith($('<span></span>').text(initial));
                }));
            } else {
                $logo.append($('<span></span>').text(initial));
            }
            $item.append($input).append($logo)
                .append($('<span class="cc-grant-mod-copy"/>').append($('<strong/>').text(label)));
            $box.append($item);
        });
        updateModuleChecks();
        $('#cc-manage-module-hint').text('Modules from Access for this brand / branch.');
    }

    function branchOptionLabel(b) {
        var id = String(b.id || '');
        var name = String(b.branch_name || '').trim();
        var code = String(b.branch_code || '').trim();
        if (name && name.toLowerCase() !== id.toLowerCase()) {
            return id + ' - ' + name;
        }
        if (code && code.toLowerCase() !== id.toLowerCase()) {
            return id + ' - ' + code;
        }
        return id || 'Branch';
    }

    function decodeBranchIds(value) {
        if (Array.isArray(value)) {
            return value.map(function (item) { return String(item || '').trim().toUpperCase(); }).filter(Boolean);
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

    function syncManageBranchHidden() {
        var ids = [];
        $('.cc-manage-branch-check:checked').each(function () {
            var id = String($(this).val() || '').trim().toUpperCase();
            if (id) { ids.push(id); }
        });
        ids.sort();
        $('#cc-manage-branch-hidden').val(JSON.stringify(ids));
        return ids;
    }

    function fillBranches(brandId, selected, thenLoadModules) {
        var selectedIds = decodeBranchIds(selected);
        var $list = $('#cc-manage-branch-list').empty();
        if (!brandId) {
            $list.html('<p class="cc-brand-id-hint">Select a brand to load branches.</p>');
            syncManageBranchHidden();
            renderModules([], {});
            $('#cc-manage-module-hint').text('Select a brand to load branches and modules.');
            return;
        }
        $.getJSON(branchesUrl, { brand_id: brandId }).done(function (res) {
            var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
            if (!rows.length) {
                $list.html('<p class="cc-brand-id-hint">No branches for this brand.</p>');
                syncManageBranchHidden();
                if (thenLoadModules !== false) { fillModules(brandId, '[]'); }
                return;
            }
            rows.forEach(function (b) {
                var id = String(b.id || '').trim().toUpperCase();
                if (!id) { return; }
                var checked = selectedIds.indexOf(id) !== -1;
                var $label = $('<label class="cc-branch-check"/>');
                $label.append($('<input type="checkbox" class="cc-manage-branch-check"/>').val(id).prop('checked', checked));
                $label.append($('<span/>').text(branchOptionLabel(b)));
                $list.append($label);
            });
            var ids = syncManageBranchHidden();
            if (thenLoadModules !== false) {
                fillModules(brandId, JSON.stringify(ids));
            }
        }).fail(function () {
            $list.html('<p class="cc-brand-id-hint">Unable to load branches.</p>');
            syncManageBranchHidden();
            if (thenLoadModules !== false) {
                fillModules(brandId, '[]');
            }
        });
    }

    function fillModules(brandId, branchId) {
        if (!brandId) {
            renderModules([], {});
            return;
        }
        $.getJSON(modulesUrl, {
            brand_id: brandId,
            branch_id: branchId || '',
            keep_modules: keepModulesCsv || ''
        }).done(function (res) {
            var rows = (res && res.data && res.data.modules) ? res.data.modules : [];
            var selectedMap = {};
            $('.cc-manage-module-check:checked').each(function () {
                selectedMap[String($(this).val())] = {
                    plan: $(this).attr('data-plan'),
                    status: $(this).attr('data-status')
                };
            });
            if (!Object.keys(selectedMap).length) {
                selectedMap = $.extend({}, existingSelectedMap);
            }
            renderModules(rows, selectedMap);
        }).fail(function () {
            renderModules([], {});
            $('#cc-manage-module-hint').text('Module list failed to load.');
        });
    }

    // Brand picker (logo + name + search) — same pattern as Access / Branch forms.
    (function paintBrandPick() {
        var $brand = $('#cc-manage-brand');
        var $btn = $('#cc-manage-brand-btn');
        var $menu = $('#cc-manage-brand-menu');
        var $list = $('#cc-manage-brand-list');
        var $empty = $('#cc-manage-brand-empty');
        var $search = $('#cc-manage-brand-search');
        var $logo = $('#cc-manage-brand-logo');
        var $name = $('#cc-manage-brand-name');
        var $code = $('#cc-manage-brand-code');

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
        $(document).on('click.ccManageBrandPick', function (e) {
            if (!$(e.target).closest('#cc-manage-brand-pick').length) { closeMenu(); }
        });
        $(window).on('resize.ccManageBrandPick scroll.ccManageBrandPick', function () {
            if (!$menu.prop('hidden')) { placeMenu(); }
        });
    })();

    $('#cc-manage-modules-all').on('change', function () {
        $('.cc-manage-module-check').prop('checked', this.checked);
        updateModuleChecks();
    });
    $(document).on('change', '.cc-manage-module-check', updateModuleChecks);

    $('#cc-manage-brand').on('change', function () {
        if (!isEdit) {
            existingSelectedMap = {};
            keepModulesCsv = '';
        }
        fillBranches($(this).val(), [], true);
    });
    $(document).on('change', '.cc-manage-branch-check', function () {
        var ids = syncManageBranchHidden();
        fillModules($('#cc-manage-brand').val() || '', JSON.stringify(ids));
    });
    $('#cc-manage-branch-all').on('click', function () {
        $('.cc-manage-branch-check').prop('checked', true);
        var ids = syncManageBranchHidden();
        fillModules($('#cc-manage-brand').val() || '', JSON.stringify(ids));
    });
    $('#cc-manage-branch-none').on('click', function () {
        $('.cc-manage-branch-check').prop('checked', false);
        syncManageBranchHidden();
        fillModules($('#cc-manage-brand').val() || '', '[]');
    });
    $('#cc-manage-plan').on('change', function () {
        applyPlanExpiry($(this).val());
    });

    $('#cc-manage-sub-form').on('submit', function () {
        if (!syncManageBranchHidden().length) {
            window.CCNotify.toast('Select at least one branch.', 'error');
            return false;
        }
        var entries = buildModulePlanStatus();
        if (!entries.length) {
            window.CCNotify.toast('Select at least one software module.', 'error');
            return false;
        }
    });

    if ($('#cc-manage-brand').val()) {
        fillBranches($('#cc-manage-brand').val(), initialBranchIds, true);
    }
    updateModuleChecks();

    $("#cc-manage-sub-form").appForm({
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
                : 'Unable to save subscription. Please review the form and try again.';
            if (window.CCNotify) {
                window.CCNotify.toast(msg, 'error');
            }
            return true; // also keep appAlert in modal body
        }
    });

    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
