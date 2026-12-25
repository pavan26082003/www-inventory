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
$allBranchesKey = function_exists('control_center_all_branches_key')
    ? control_center_all_branches_key()
    : 'All branches';
$currentBranch = $isEdit
    ? control_center_normalize_branch_id($subscription['branch_id'] ?? $allBranchesKey)
    : $allBranchesKey;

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

<?php echo form_open(get_uri('api/v1/control-center/save-subscription'), array('id' => 'cc-subscription-form', 'class' => 'general-form cc-brand-form', 'role' => 'form')); ?>
<input type="hidden" name="id" value="<?php echo $id; ?>">
<input type="hidden" name="module_plan_status" id="cc-sub-module-plan-status" value="">
<div class="modal-body clearfix">
    <div class="container-fluid">
        <div class="form-group">
            <label>Brand <span class="text-danger">*</span></label>
            <select name="brand_id" id="cc-sub-brand" class="form-control" required>
                <option value="">Select brand</option>
                <?php foreach ($brands as $b) { ?>
                    <option value="<?php echo htmlspecialchars((string) $b['id'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo control_center_normalize_brand_id($currentBrand) === control_center_normalize_brand_id($b['id'] ?? '') ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars((string) ($b['brand_name'] ?? $b['id']), ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="form-group">
            <label>Branch <span class="text-danger">*</span></label>
            <select name="branch_id" id="cc-sub-branch" class="form-control" required>
                <option value="<?php echo htmlspecialchars($allBranchesKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo control_center_is_all_branches($currentBranch) ? 'selected' : ''; ?>><?php echo htmlspecialchars($allBranchesKey, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php foreach ($branches as $br) {
                    $brid = control_center_normalize_branch_id($br['id'] ?? '');
                    if (control_center_is_all_branches($brid)) {
                        continue;
                    }
                    ?>
                    <option value="<?php echo htmlspecialchars($brid, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($brid === $currentBranch) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars((string) ($br['branch_name'] ?? $brid), ENT_QUOTES, 'UTF-8'); ?>
                        <?php if (!empty($br['branch_code'])) { echo ' (' . htmlspecialchars((string) $br['branch_code'], ENT_QUOTES, 'UTF-8') . ')'; } ?>
                    </option>
                <?php } ?>
            </select>
            <p class="cc-brand-id-hint">Uses access grants for this brand/branch. <code>all</code> = company-wide.</p>
        </div>

        <div class="form-group">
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

        <div class="form-group">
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
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Plan <span class="text-danger">*</span></label>
                        <select name="plan_code" id="cc-sub-plan" class="form-control">
                            <?php foreach ($plans as $code => $plan) { ?>
                                <option value="<?php echo htmlspecialchars($code, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $currentPlan === $code ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($plan['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Status <span class="text-danger">*</span></label>
                        <select name="subscription_status" id="cc-sub-status" class="form-control">
                            <?php foreach (array('active', 'inactive', 'suspended', 'expired', 'trial') as $st) { ?>
                                <option value="<?php echo $st; ?>" <?php echo $currentStatus === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                            <?php } ?>
                        </select>
                    </div>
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

        <div class="form-group">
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
    var selectedBranch = <?php echo json_encode((string) $currentBranch); ?>;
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

    var allBranchesKey = <?php echo json_encode($allBranchesKey); ?>;

    function isAllBranchesValue(v) {
        v = String(v || '').toLowerCase().replace(/\s+/g, ' ').trim();
        return !v || v === 'all' || v === '0' || v === 'all_branches' || v === 'all branches';
    }

    function loadBranches(brandId, selected) {
        var $branch = $('#cc-sub-branch');
        $branch.html($('<option/>').val(allBranchesKey).text(allBranchesKey));
        if (!brandId) { return; }
        $.getJSON(branchesUrl, { brand_id: brandId }).done(function (res) {
            var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
            rows.forEach(function (br) {
                var id = String(br.id || '');
                if (!id || isAllBranchesValue(id)) { return; }
                var label = (br.branch_name || id) + (br.branch_code ? (' (' + br.branch_code + ')') : '');
                var $opt = $('<option/>').val(id).text(label);
                if (String(selected) === id) { $opt.prop('selected', true); }
                $branch.append($opt);
            });
            if (isAllBranchesValue(selected)) {
                $branch.val(allBranchesKey);
            }
        });
    }

    function loadModules(brandId, branchId) {
        if (!brandId) {
            renderModules([], {});
            return;
        }
        $.getJSON(modulesUrl, { brand_id: brandId, branch_id: branchId || allBranchesKey }).done(function (res) {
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
        loadBranches(brandId, allBranchesKey);
        loadModules(brandId, allBranchesKey);
    });
    $('#cc-sub-branch').on('change', function () {
        loadModules($('#cc-sub-brand').val(), $(this).val() || allBranchesKey);
    });

    $('#cc-subscription-form').on('submit', function () {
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
        loadBranches($('#cc-sub-brand').val(), selectedBranch);
        loadModules($('#cc-sub-brand').val(), selectedBranch || allBranchesKey);
    }
    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
