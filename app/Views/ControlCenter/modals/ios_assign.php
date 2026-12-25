<?php
$nodes = isset($nodes) && is_array($nodes) ? $nodes : array();
$brands = isset($brands) && is_array($brands) ? $brands : array();
$modules = isset($modules) && is_array($modules) ? $modules : array();
$selectedBrandId = control_center_normalize_brand_id($selectedBrandId ?? '');
$selectedBranchId = trim((string) ($selectedBranchId ?? ''));
$selectedModuleKey = strtolower(trim((string) ($selectedModuleKey ?? '')));
$selectedNodeId = trim((string) ($selectedNodeId ?? ($ios_node_id ?? '')));
$branchesUrl = isset($branchesUrl) ? (string) $branchesUrl : get_uri('api/v1/control-center/brand-branches');
$assignUrl = isset($assignUrl) ? (string) $assignUrl : get_uri('api/v1/control-center/assign-ios-link');
?>
<form id="cc-ios-assign-form" class="cc-mini-form cc-brand-form" novalidate>
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
    <div class="modal-body clearfix">
        <div class="cc-brand-stack">
            <div class="cc-field cc-brand-full">
                <label>IOS ID <span class="text-danger">*</span></label>
                <select name="ios_node_id" id="cc-ios-node" class="form-control" required>
                    <option value="">Select unassigned IOS ID</option>
                    <?php foreach ($nodes as $node) {
                        $nodeId = trim((string) ($node['node_id'] ?? ''));
                        if ($nodeId === '') {
                            continue;
                        }
                        $productId = (int) ($node['id'] ?? 0);
                        $label = $nodeId;
                        $name = trim((string) ($node['product_name'] ?? ($node['model_name'] ?? '')));
                        if ($name !== '') {
                            $label .= ' · ' . $name;
                        }
                        $nodeSelected = ($selectedNodeId !== '' && strcasecmp($selectedNodeId, $nodeId) === 0);
                        ?>
                        <option value="<?php echo htmlspecialchars($nodeId, ENT_QUOTES, 'UTF-8'); ?>"
                                data-product-id="<?php echo $productId; ?>"
                                <?php echo $nodeSelected ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <?php if (empty($nodes)) { ?>
                    <p class="cc-muted-note" style="margin-top:6px;">No UNASSIGNED IOS IDs in the pool right now.</p>
                <?php } ?>
                <input type="hidden" name="ios_product_id" id="cc-ios-product-id" value="">
            </div>

            <div class="cc-field cc-brand-full">
                <label>Brand <span class="text-danger">*</span></label>
                <select name="brand_id" id="cc-ios-brand" class="form-control" required>
                    <option value="">Select brand</option>
                    <?php foreach ($brands as $brand) {
                        $code = trim((string) ($brand['brand_code'] ?? ($brand['brand_id'] ?? '')));
                        $id = (string) ($brand['id'] ?? '');
                        $value = $code !== '' ? $code : $id;
                        if ($value === '') {
                            continue;
                        }
                        $name = (string) ($brand['brand_name'] ?? 'Brand');
                        $selected = ($selectedBrandId !== '' && (
                            strcasecmp($selectedBrandId, $value) === 0
                            || strcasecmp($selectedBrandId, $id) === 0
                            || strcasecmp($selectedBrandId, $code) === 0
                        ));
                        ?>
                        <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"
                                data-brand-pk="<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $selected ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($name . ($code !== '' ? ' · ' . $code : ''), ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="cc-field cc-brand-full">
                <label>branch_id <span class="text-danger">*</span></label>
                <select name="branch_id" id="cc-ios-branch" class="form-control" required>
                    <option value="">Select branch</option>
                </select>
                <p class="cc-muted-note" style="margin-top:6px;">One branch_id per IOS link (Option A).</p>
            </div>

            <div class="cc-field cc-brand-full">
                <label>Module <span class="text-danger">*</span></label>
                <select name="module_key" id="cc-ios-module" class="form-control" required>
                    <option value="">Select module</option>
                    <?php foreach ($modules as $mod) {
                        $mk = strtolower((string) ($mod['module_key'] ?? ''));
                        if ($mk === '') {
                            continue;
                        }
                        $label = (string) ($mod['module_name'] ?? $mk);
                        ?>
                        <option value="<?php echo htmlspecialchars($mk, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $selectedModuleKey === $mk ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label . ' · ' . $mk, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="cc-field cc-brand-full">
                <label>Notes</label>
                <input type="text" name="notes" class="form-control" maxlength="500" placeholder="Optional note">
            </div>
            <div id="cc-ios-assign-msg" class="text-off cc-brand-full"></div>
        </div>
    </div>
    <div class="modal-footer cc-mini-footer">
        <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="cc-btn cc-btn-primary" id="cc-ios-assign-save" <?php echo empty($nodes) ? 'disabled' : ''; ?>>Assign IOS</button>
    </div>
</form>
<script>
(function ($) {
    var $form = $('#cc-ios-assign-form');
    if (!$form.length) { return; }
    var branchesUrl = <?php echo json_encode($branchesUrl); ?>;
    var assignUrl = <?php echo json_encode($assignUrl); ?>;
    var preferredBranch = <?php echo json_encode($selectedBranchId); ?>;
    var saving = false;

    function showMsg(text, ok) {
        $('#cc-ios-assign-msg').text(text || '').css('color', ok ? '' : '#b42318');
    }

    function syncProductId() {
        var pid = $('#cc-ios-node option:selected').data('product-id') || '';
        $('#cc-ios-product-id').val(pid);
    }

    function loadBranches(keepValue) {
        var brand = String($('#cc-ios-brand').val() || '');
        var $branch = $('#cc-ios-branch');
        $branch.html('<option value="">Loading…</option>');
        if (!brand) {
            $branch.html('<option value="">Select branch</option>');
            return;
        }
        $.getJSON(branchesUrl, { brand_id: brand })
            .done(function (res) {
                var rows = (res && res.data && res.data.branches) ? res.data.branches : [];
                var html = '<option value="">Select branch</option>';
                rows.forEach(function (b) {
                    var code = String(b.branch_code || b.branch_id || '').trim();
                    if (!code) { return; }
                    var name = String(b.branch_name || code);
                    var sel = (keepValue && String(keepValue) === code) ? ' selected' : '';
                    html += '<option value="' + $('<div/>').text(code).html() + '"' + sel + '>' +
                        $('<div/>').text(name + ' · ' + code).html() + '</option>';
                });
                $branch.html(html);
                if (keepValue) {
                    $branch.val(keepValue);
                }
            })
            .fail(function () {
                $branch.html('<option value="">Could not load branches</option>');
            });
    }

    $('#cc-ios-node').on('change', syncProductId);
    $('#cc-ios-brand').on('change', function () {
        loadBranches(preferredBranch || '');
        preferredBranch = '';
    });

    syncProductId();
    if ($('#cc-ios-brand').val()) {
        loadBranches(preferredBranch || '');
    }

    $form.on('submit', function (e) {
        e.preventDefault();
        if (saving) { return; }
        var node = String($('#cc-ios-node').val() || '');
        var brand = String($('#cc-ios-brand').val() || '');
        var branch = String($('#cc-ios-branch').val() || '');
        var moduleKey = String($('#cc-ios-module').val() || '');
        if (!node || !brand || !branch || !moduleKey) {
            showMsg('IOS ID, brand, branch_id, and module are required.', false);
            return;
        }
        saving = true;
        $('#cc-ios-assign-save').prop('disabled', true);
        showMsg('Assigning…', true);
        $.ajax({
            url: assignUrl,
            method: 'POST',
            dataType: 'json',
            data: $form.serialize()
        }).done(function (res) {
            if (res && res.success) {
                showMsg(res.message || 'Assigned.', true);
                if (window.CCNotify && CCNotify.success) { CCNotify.success(res.message || 'IOS linked.'); }
                setTimeout(function () {
                    try { $('#ajaxModal').modal('hide'); } catch (err) {}
                    window.location.reload();
                }, 450);
            } else {
                showMsg((res && res.message) || 'Assign failed.', false);
                saving = false;
                $('#cc-ios-assign-save').prop('disabled', false);
            }
        }).fail(function (xhr) {
            var msg = 'Assign failed.';
            try {
                var j = JSON.parse(xhr.responseText || '{}');
                if (j.message) { msg = j.message; }
            } catch (err) {}
            showMsg(msg, false);
            saving = false;
            $('#cc-ios-assign-save').prop('disabled', false);
        });
    });
})(window.jQuery);
</script>
