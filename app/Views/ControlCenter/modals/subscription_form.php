<?php
$subscription = isset($subscription) && is_array($subscription) ? $subscription : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$branches = isset($branches) && is_array($branches) ? $branches : array();
$selectedBrandId = control_center_normalize_brand_id($selectedBrandId ?? '');
$isEdit = !empty($subscription['id']);
$id = (int) ($subscription['id'] ?? 0);
$currentBrand = $isEdit
    ? control_center_normalize_brand_id($subscription['brand_id'] ?? '')
    : control_center_normalize_brand_id($selectedBrandId);
$currentBranchIds = $isEdit && function_exists('control_center_decode_branch_ids')
    ? control_center_decode_branch_ids($subscription['branch_id'] ?? '[]')
    : array();
$currentBranchJson = function_exists('control_center_encode_branch_ids')
    ? control_center_encode_branch_ids($currentBranchIds)
    : '[]';
$selectedBranchLookup = array_fill_keys($currentBranchIds, true);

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
if (!$currentModules && !empty($subscription['modules']) && is_array($subscription['modules'])) {
    $currentModules = $subscription['modules'];
}
$currentModuleLookup = array();
foreach ($currentModules as $mk) {
    $currentModuleLookup[strtolower(trim((string) $mk))] = true;
}

$currentStatus = $isEdit ? (string) ($subscription['subscription_status'] ?? 'active') : 'active';
$currentPlan = $isEdit ? control_center_resolve_plan_code($subscription) : 'pro';
$plans = control_center_subscription_plans();
$planMode = 'same';
if (count($entryByModule) > 1) {
    $plansSeen = array();
    foreach ($entryByModule as $entry) {
        $plansSeen[strtolower((string) ($entry['plan'] ?? ''))] = true;
    }
    if (count($plansSeen) > 1) {
        $planMode = 'custom';
    }
}
?>

<?php echo form_open(get_uri('api/v1/control-center/save-subscription'), array('id' => 'cc-subscription-form', 'class' => 'general-form cc-brand-form cc-grant-pro', 'role' => 'form')); ?>
<input type="hidden" name="id" value="<?php echo $id; ?>">
<input type="hidden" name="module_plan_status" id="cc-sub-module-plan-status" value="">
<div class="modal-body clearfix">
    <div class="cc-grant-pro-stack">
        <div class="cc-field">
            <label>Brand <span class="text-danger">*</span></label>
            <select name="brand_id" id="cc-sub-brand" class="form-control" required>
                <option value="">Select brand</option>
                <?php foreach ($brands as $b) {
                    $optionBrand = control_center_normalize_brand_id($b['brand_code'] ?? ($b['brand_id'] ?? ''));
                    if ($optionBrand === '' || ctype_digit($optionBrand)) {
                        continue;
                    }
                    $brandName = trim((string) ($b['brand_name'] ?? ($b['name'] ?? $optionBrand)));
                    ?>
                    <option value="<?php echo htmlspecialchars($optionBrand, ENT_QUOTES, 'UTF-8'); ?>" <?php echo control_center_normalize_brand_id($currentBrand) === $optionBrand ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($brandName . ' · ' . $optionBrand, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="cc-field">
            <label>Branches <span class="text-danger">*</span></label>
            <input type="hidden" name="branch_id" id="cc-sub-branch-hidden" value="<?php echo htmlspecialchars($currentBranchJson, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="cc-branch-check-toolbar">
                <button type="button" class="cc-link" id="cc-sub-branch-all">Select all</button>
                <button type="button" class="cc-link" id="cc-sub-branch-none">Clear</button>
            </div>
            <div id="cc-sub-branch-list" class="cc-branch-check-list">
                <?php
                $branchOptions = 0;
                foreach ($branches as $br) {
                    $brid = strtoupper(trim((string) ($br['id'] ?? '')));
                    if ($brid === '' || (function_exists('control_center_is_legacy_all_branches') && control_center_is_legacy_all_branches($brid))) {
                        continue;
                    }
                    $branchOptions++;
                    $label = trim((string) ($br['branch_name'] ?? $brid));
                    if (!empty($br['branch_code'])) {
                        $label .= ' (' . (string) $br['branch_code'] . ')';
                    }
                    $checked = isset($selectedBranchLookup[$brid]);
                    ?>
                    <label class="cc-branch-check">
                        <input type="checkbox" class="cc-sub-branch-check" value="<?php echo htmlspecialchars($brid, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $checked ? 'checked' : ''; ?>>
                        <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                    </label>
                <?php } ?>
                <?php if ($branchOptions === 0) { ?>
                    <p class="cc-brand-id-hint">Select a brand to load branches. At least one branch is required.</p>
                <?php } ?>
            </div>
            <p class="cc-brand-id-hint">Selected branches are stored as a JSON list of branch ids.</p>
        </div>

        <div class="cc-field">
            <label>Modules from access <span class="text-danger">*</span></label>
            <div class="cc-module-multi" id="cc-sub-modules">
                <?php if (!$modules) { ?>
                    <p class="cc-brand-id-hint" id="cc-sub-modules-empty">Select a brand to load modules granted in access.</p>
                <?php } else {
                    foreach ($modules as $m) {
                        $key = strtolower(trim((string) ($m['module_key'] ?? '')));
                        if ($key === '') {
                            continue;
                        }
                        $label = trim((string) ($m['module_name'] ?? $key));
                        $on = isset($currentModuleLookup[$key]);
                        $entryPlan = strtolower((string) (($entryByModule[$key]['plan'] ?? $currentPlan)));
                        $entryStatus = strtolower((string) (($entryByModule[$key]['status'] ?? $currentStatus)));
                        ?>
                        <label class="cc-module-multi-item <?php echo $on ? 'is-on' : ''; ?>">
                            <input type="checkbox" class="cc-sub-module-check" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $on ? 'checked' : ''; ?>
                                   data-plan="<?php echo htmlspecialchars($entryPlan, ENT_QUOTES, 'UTF-8'); ?>"
                                   data-status="<?php echo htmlspecialchars($entryStatus, ENT_QUOTES, 'UTF-8'); ?>">
                            <span>
                                <strong><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong>
                                <em><?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?></em>
                            </span>
                        </label>
                    <?php }
                } ?>
            </div>
        </div>

        <div class="cc-field">
            <label>Plan mode</label>
            <div class="cc-branch-scope-options" role="radiogroup" aria-label="Plan mode">
                <label class="cc-branch-scope-option">
                    <input type="radio" name="plan_mode" value="same" <?php echo $planMode === 'same' ? 'checked' : ''; ?>>
                    <span><strong>Same plan for all</strong><em>One plan + status applied to every selected module</em></span>
                </label>
                <label class="cc-branch-scope-option">
                    <input type="radio" name="plan_mode" value="custom" <?php echo $planMode === 'custom' ? 'checked' : ''; ?>>
                    <span><strong>Custom per module</strong><em>Set plan and status for each checked module</em></span>
                </label>
            </div>
        </div>

        <div id="cc-sub-same-plan-wrap">
            <div class="cc-grant-pro-row">
                <div class="cc-field">
                    <label>Plan <span class="text-danger">*</span></label>
                    <select name="plan_code" id="cc-sub-plan" class="form-control">
                        <?php foreach ($plans as $code => $plan) { ?>
                            <option value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $currentPlan === $code ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($plan['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="cc-field">
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="subscription_status" id="cc-sub-status" class="form-control">
                        <?php foreach (array('active', 'inactive', 'suspended', 'expired', 'trial') as $st) { ?>
                            <option value="<?php echo $st; ?>" <?php echo $currentStatus === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>
        </div>

        <div id="cc-sub-custom-plan-wrap" style="<?php echo $planMode === 'custom' ? '' : 'display:none;'; ?>">
            <div class="table-responsive">
                <table class="cc-table" id="cc-sub-custom-table">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Plan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        <div class="cc-field">
            <label>Expires at</label>
            <input type="datetime-local" name="expires_at" class="form-control"
                   value="<?php echo !empty($subscription['expires_at']) ? htmlspecialchars(date('Y-m-d\TH:i', strtotime($subscription['expires_at'])), ENT_QUOTES, 'UTF-8') : ''; ?>">
        </div>
    </div>
</div>
<div class="modal-footer cc-mini-footer">
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="cc-btn cc-btn-primary"><?php echo $isEdit ? 'Update subscription' : 'Save subscription'; ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
(function ($) {
    if (!$) { return; }

    var plans = <?php echo json_encode($plans); ?>;
    var initialBranchIds = <?php echo json_encode(array_values($currentBranchIds)); ?>;
    var modulesUrl = <?php echo json_encode(get_uri('api/v1/control-center/brand-available-modules')); ?>;
    var branchesUrl = <?php echo json_encode(get_uri('api/v1/control-center/brand-branches')); ?>;

    function planOptions(selected) {
        var html = '';
        Object.keys(plans || {}).forEach(function (code) {
            html += '<option value="' + code + '"' + (code === selected ? ' selected' : '') + '>'
                + (plans[code].label || code) + '</option>';
        });
        return html;
    }

    function statusOptions(selected) {
        return ['active', 'inactive', 'suspended', 'expired', 'trial'].map(function (st) {
            return '<option value="' + st + '"' + (st === selected ? ' selected' : '') + '>'
                + st.charAt(0).toUpperCase() + st.slice(1) + '</option>';
        }).join('');
    }

    function planMode() {
        return $('input[name="plan_mode"]:checked').val() || 'same';
    }

    function syncPlanModeUi() {
        var custom = planMode() === 'custom';
        $('#cc-sub-same-plan-wrap').toggle(!custom);
        $('#cc-sub-custom-plan-wrap').toggle(custom);
        rebuildCustomRows();
    }

    function rebuildCustomRows() {
        var $tbody = $('#cc-sub-custom-table tbody').empty();
        var sharedPlan = $('#cc-sub-plan').val() || 'basic';
        var sharedStatus = $('#cc-sub-status').val() || 'active';
        $('.cc-sub-module-check:checked').each(function () {
            var key = String($(this).val() || '');
            var label = $(this).closest('label').find('strong').text() || key;
            var plan = $(this).attr('data-plan') || sharedPlan;
            var status = $(this).attr('data-status') || sharedStatus;
            var $tr = $('<tr/>');
            $tr.append($('<td/>').text(label));
            $tr.append($('<td/>').html('<select class="form-control cc-sub-custom-plan" data-module="' + key + '">' + planOptions(plan) + '</select>'));
            $tr.append($('<td/>').html('<select class="form-control cc-sub-custom-status" data-module="' + key + '">' + statusOptions(status) + '</select>'));
            $tbody.append($tr);
        });
    }

    function buildModulePlanStatus() {
        var entries = [];
        var mode = planMode();
        var sharedPlan = $('#cc-sub-plan').val() || 'basic';
        var sharedStatus = $('#cc-sub-status').val() || 'active';
        $('.cc-sub-module-check:checked').each(function () {
            var key = String($(this).val() || '');
            if (!key) { return; }
            var plan = sharedPlan;
            var status = sharedStatus;
            if (mode === 'custom') {
                plan = String($('.cc-sub-custom-plan[data-module="' + key + '"]').val() || plan);
                status = String($('.cc-sub-custom-status[data-module="' + key + '"]').val() || status);
            }
            entries.push({ module_key: key, plan: plan, status: status });
        });
        $('#cc-sub-module-plan-status').val(JSON.stringify(entries));
        return entries;
    }

    function renderModules(rows, selectedMap) {
        var $box = $('#cc-sub-modules').empty();
        if (!rows.length) {
            $box.html('<p class="cc-brand-id-hint">No modules found in access for this brand/branch.</p>');
            rebuildCustomRows();
            return;
        }
        rows.forEach(function (m) {
            var key = String(m.module_key || '').toLowerCase();
            if (!key) { return; }
            var label = m.module_name || key;
            var on = !!(selectedMap && selectedMap[key]);
            var $item = $('<label class="cc-module-multi-item"/>').toggleClass('is-on', on);
            var $input = $('<input type="checkbox" class="cc-sub-module-check"/>')
                .val(key)
                .prop('checked', on)
                .attr('data-plan', (selectedMap && selectedMap[key] && selectedMap[key].plan) || $('#cc-sub-plan').val() || 'pro')
                .attr('data-status', (selectedMap && selectedMap[key] && selectedMap[key].status) || $('#cc-sub-status').val() || 'active');
            $item.append($input).append($('<span/>').append($('<strong/>').text(label)).append($('<em/>').text(key)));
            $box.append($item);
        });
        rebuildCustomRows();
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

    function syncBranchHidden() {
        var ids = [];
        $('.cc-sub-branch-check:checked').each(function () {
            var id = String($(this).val() || '').trim().toUpperCase();
            if (id) { ids.push(id); }
        });
        ids.sort();
        $('#cc-sub-branch-hidden').val(JSON.stringify(ids));
        return ids;
    }

    function loadBranches(brandId, selected) {
        var selectedIds = decodeBranchIds(selected);
        var $list = $('#cc-sub-branch-list').empty();
        if (!brandId) {
            $list.html('<p class="cc-brand-id-hint">Select a brand to load branches.</p>');
            syncBranchHidden();
            return;
        }
        $.getJSON(branchesUrl, { brand_id: brandId }).done(function (res) {
            var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
            if (!rows.length) {
                $list.html('<p class="cc-brand-id-hint">No branches for this brand.</p>');
                syncBranchHidden();
                return;
            }
            rows.forEach(function (br) {
                var id = String(br.id || '').trim().toUpperCase();
                if (!id) { return; }
                var label = (br.branch_name || id) + (br.branch_code ? (' (' + br.branch_code + ')') : '');
                var checked = selectedIds.indexOf(id) !== -1;
                var $label = $('<label class="cc-branch-check"/>');
                $label.append($('<input type="checkbox" class="cc-sub-branch-check"/>').val(id).prop('checked', checked));
                $label.append($('<span/>').text(label));
                $list.append($label);
            });
            syncBranchHidden();
        }).fail(function () {
            $list.html('<p class="cc-brand-id-hint">Unable to load branches.</p>');
            syncBranchHidden();
        });
    }

    function loadModules(brandId, branchId) {
        if (!brandId) {
            renderModules([], {});
            return;
        }
        $.getJSON(modulesUrl, { brand_id: brandId, branch_id: branchId || '[]' }).done(function (res) {
            var rows = (res && res.data && res.data.modules) ? res.data.modules : [];
            var selectedMap = {};
            $('.cc-sub-module-check:checked').each(function () {
                selectedMap[String($(this).val())] = {
                    plan: $(this).attr('data-plan'),
                    status: $(this).attr('data-status')
                };
            });
            if (!Object.keys(selectedMap).length) {
                <?php foreach ($entryByModule as $mk => $entry) { ?>
                selectedMap[<?php echo json_encode($mk); ?>] = {
                    plan: <?php echo json_encode((string) ($entry['plan'] ?? 'pro')); ?>,
                    status: <?php echo json_encode((string) ($entry['status'] ?? 'active')); ?>
                };
                <?php } ?>
            }
            renderModules(rows, selectedMap);
        }).fail(function () {
            renderModules([], {});
        });
    }

    $('input[name="plan_mode"]').on('change', syncPlanModeUi);
    $(document).on('change', '.cc-sub-module-check', function () {
        $(this).closest('label').toggleClass('is-on', this.checked);
        rebuildCustomRows();
    });

    $('#cc-sub-brand').on('change', function () {
        var brandId = $(this).val();
        loadBranches(brandId, []);
        loadModules(brandId, '[]');
    });
    $(document).on('change', '.cc-sub-branch-check', function () {
        var ids = syncBranchHidden();
        loadModules($('#cc-sub-brand').val(), JSON.stringify(ids));
    });
    $('#cc-sub-branch-all').on('click', function () {
        $('.cc-sub-branch-check').prop('checked', true);
        var ids = syncBranchHidden();
        loadModules($('#cc-sub-brand').val(), JSON.stringify(ids));
    });
    $('#cc-sub-branch-none').on('click', function () {
        $('.cc-sub-branch-check').prop('checked', false);
        syncBranchHidden();
        loadModules($('#cc-sub-brand').val(), '[]');
    });

    $('#cc-subscription-form').on('submit', function () {
        if (!syncBranchHidden().length) {
            window.CCNotify.toast('Select at least one branch.', 'error');
            return false;
        }
        var entries = buildModulePlanStatus();
        if (!entries.length) {
            window.CCNotify.toast('Select at least one module.', 'error');
            return false;
        }
    });

    $("#cc-subscription-form").appForm({
        onAjaxSuccess: function (result) {
            if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(result); }
        },
        onSuccess: function (result) {
            if (result.redirect) {
                window.location = result.redirect;
                return;
            }
            location.reload();
        }
    });

    syncPlanModeUi();
    if ($('#cc-sub-brand').val()) {
        loadBranches($('#cc-sub-brand').val(), initialBranchIds);
        loadModules($('#cc-sub-brand').val(), JSON.stringify(initialBranchIds));
    } else {
        syncBranchHidden();
    }
    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
