<?php
$brand = isset($brand) && is_array($brand) ? $brand : array();
$module = isset($module) && is_array($module) ? $module : array();
$brandSubscription = isset($brandSubscription) && is_array($brandSubscription) ? $brandSubscription : array();
$branches = isset($branches) && is_array($branches) ? $branches : array();
$permissions = isset($permissions) && is_array($permissions) ? $permissions : array();

$brandId = control_center_normalize_brand_id($brand['id'] ?? '');
$moduleKey = (string) ($module['module_key'] ?? '');
$brandEnabled = !empty($brandSubscription['id']) && strtolower((string) ($brandSubscription['subscription_status'] ?? '')) === 'active';

$enabledBranches = 0;
foreach ($branches as $branch) {
    if (strtolower((string) ($branch['subscription_status'] ?? '')) === 'active') {
        $enabledBranches++;
    }
}

ob_start();
echo '<a class="cc-btn" href="' . get_uri('control-center/brand/' . rawurlencode($brandId) . '?tab=applications') . '"><i data-feather="arrow-left" class="icon-14"></i> Back to brand</a>';
echo '<a class="cc-btn" href="' . get_uri('control-center/access') . '"><i data-feather="key" class="icon-14"></i> Access console</a>';
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-breadcrumb">
    <a href="<?php echo get_uri('control-center'); ?>">Control Center</a>
    <span>/</span>
    <a href="<?php echo get_uri('control-center/brand/' . rawurlencode($brandId) . '?tab=applications'); ?>">
        <?php echo htmlspecialchars((string) ($brand['brand_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
    </a>
    <span>/</span>
    <span><?php echo htmlspecialchars((string) ($module['module_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
</div>

<p class="cc-muted-note" style="margin:0 0 14px;">
    Module access is attached to this brand only — not to the owner user. Other brands owned by the same person keep their own module set.
</p>

<div class="cc-kpi-strip cols-auto">
    <div class="cc-kpi-card tone-<?php echo $brandEnabled ? 'emerald' : 'rose'; ?>">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="briefcase"></i></span><span class="cc-kpi-label">Brand access</span></div>
        <div class="cc-kpi-value"><?php echo $brandEnabled ? 'On' : 'Off'; ?></div>
        <div class="cc-kpi-meta">parent subscription</div>
    </div>
    <div class="cc-kpi-card tone-sky">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="git-branch"></i></span><span class="cc-kpi-label">Branches on</span></div>
        <div class="cc-kpi-value"><?php echo $enabledBranches; ?></div>
        <div class="cc-kpi-meta">of <?php echo count($branches); ?> total</div>
    </div>
    <div class="cc-kpi-card tone-violet">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="shield"></i></span><span class="cc-kpi-label">Permissions</span></div>
        <div class="cc-kpi-value"><?php echo count($permissions); ?></div>
        <div class="cc-kpi-meta">catalogue rows</div>
    </div>
</div>

<div class="cc-surface-section">
    <div class="cc-section-head" style="margin-bottom:12px;"><h2>Brand access</h2></div>
    <div class="cc-switch-row">
        <div>
            <strong><?php echo htmlspecialchars((string) ($module['module_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
            <div class="cc-muted-note">Parent subscription for all branches</div>
        </div>
        <label style="display:inline-flex; align-items:center; gap:8px; margin:0;">
            <input type="checkbox" id="ccBrandToggle" <?php echo $brandEnabled ? 'checked' : ''; ?>
                   data-brand-id="<?php echo $brandId; ?>"
                   data-module-key="<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>">
            <span id="ccBrandToggleLabel"><?php echo $brandEnabled ? 'Enabled' : 'Disabled'; ?></span>
        </label>
    </div>
</div>

<div class="cc-surface-section">
    <div class="cc-section-head" style="margin-bottom:12px;"><h2>Branch access</h2></div>
    <?php if (empty($branches)) { ?>
        <div class="cc-empty" style="padding:18px;">No branches for this brand.</div>
    <?php } else { ?>
        <?php foreach ($branches as $branch) {
            $branchOn = strtolower((string) ($branch['subscription_status'] ?? '')) === 'active';
            ?>
            <div class="cc-switch-row">
                <div>
                    <strong><?php echo htmlspecialchars((string) $branch['branch_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <div class="cc-muted-note">
                        <?php echo htmlspecialchars((string) ($branch['id'] ?? ($branch['branch_code'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
                        <?php if (!empty($branch['city'])) { echo ' · ' . htmlspecialchars((string) $branch['city'], ENT_QUOTES, 'UTF-8'); } ?>
                    </div>
                </div>
                <label style="display:inline-flex; align-items:center; gap:8px; margin:0;">
                    <input type="checkbox" class="cc-branch-toggle"
                           <?php echo $branchOn ? 'checked' : ''; ?>
                           <?php echo $brandEnabled ? '' : 'disabled'; ?>
                           data-brand-id="<?php echo $brandId; ?>"
                           data-branch-id="<?php echo htmlspecialchars((string) ($branch['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                           data-module-key="<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>">
                    <span><?php echo $branchOn ? 'Enabled' : 'Disabled'; ?></span>
                </label>
            </div>
        <?php } ?>
    <?php } ?>
</div>

<div class="cc-surface-section cc-surface-section-last">
    <div class="cc-section-head" style="margin-bottom:12px;"><h2>Permission catalogue</h2></div>
    <p class="cc-muted-note" style="margin:0 0 10px;">
        Real permissions from <code>erp_permissions</code>. Levels follow existing ERP access_level values (viewer / operator / manager / admin).
    </p>
    <?php if (empty($permissions)) { ?>
        <div class="cc-empty">No permission catalogue rows for this application yet.</div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="cc-table">
                <thead>
                    <tr>
                        <th>Permission</th>
                        <th>Key</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permissions as $perm) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) $perm['permission_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><code><?php echo htmlspecialchars((string) $perm['permission_key'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td>
                                <span class="<?php echo control_center_status_chip_class($perm['status'] ?? ''); ?>">
                                    <?php echo htmlspecialchars((string) ($perm['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<script>
(function ($) {
    if (!$) { return; }

    function postToggle(url, data, $input) {
        var payload = data || {};
        if (window.ccAttachCsrf) { window.ccAttachCsrf(payload); }
        $input.prop('disabled', true);
        $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: payload
        }).done(function (res) {
            if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(res); }
            if (res && res.success) {
                if (window.CCNotify) {
                    window.CCNotify.go(window.location.href, res.message || 'Saved.', 'success');
                    return;
                }
                window.location.reload();
            } else {
                $input.prop('checked', !$input.prop('checked'));
                $input.prop('disabled', false);
                window.CCNotify.toast((res && res.message) ? res.message : 'Unable to save access change.', 'error');
            }
        }).fail(function () {
            $input.prop('checked', !$input.prop('checked'));
            $input.prop('disabled', false);
            window.CCNotify.toast('Request failed.', 'error');
        });
    }

    $('#ccBrandToggle').on('change', function () {
        var $el = $(this);
        $('#ccBrandToggleLabel').text($el.is(':checked') ? 'Enabled' : 'Disabled');
        postToggle(<?php echo json_encode(get_uri('api/v1/control-center/set-brand-application')); ?>, {
            brand_id: $el.data('brand-id'),
            module_key: $el.data('module-key'),
            enabled: $el.is(':checked') ? 1 : 0
        }, $el);
    });

    $('.cc-branch-toggle').on('change', function () {
        var $el = $(this);
        $el.closest('label').find('span').text($el.is(':checked') ? 'Enabled' : 'Disabled');
        postToggle(<?php echo json_encode(get_uri('api/v1/control-center/set-branch-application')); ?>, {
            brand_id: $el.data('brand-id'),
            branch_id: $el.data('branch-id'),
            module_key: $el.data('module-key'),
            enabled: $el.is(':checked') ? 1 : 0
        }, $el);
    });
})(window.jQuery);
</script>
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'brands',
    'ccTitle' => (string) ($module['module_name'] ?? 'Application'),
    'ccSubtitle' => ((string) ($brand['brand_name'] ?? '')) . ' · application access',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
