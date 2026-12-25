<?php
$module = isset($module) && is_array($module) ? $module : array();
$isEdit = !empty($module['id']);
$apiUrl = get_uri('api/v1/control-center/save-module');
$statuses = array(
    'active' => 'Active',
    'coming_soon' => 'Coming soon',
    'inactive' => 'Inactive',
    'archived' => 'Archived',
);
$currentStatus = (string) ($module['status'] ?? 'active');
$currentProvisioning = strtolower(trim((string) ($module['access_provisioning'] ?? 'grant_only')));
if (!in_array($currentProvisioning, array('grant_only', 'employee_directory'), true)) {
    $currentProvisioning = 'grant_only';
}
$provisioningOptions = array(
    'grant_only' => 'Grant from Control Center (no employee directory)',
    'employee_directory' => 'Has employee / people directory (add users inside module)',
);
$logoUrl = !empty($module['logo_path']) ? control_center_public_url($module['logo_path']) : '';
?>

<form id="cc-module-form" class="cc-mini-form cc-brand-form" enctype="multipart/form-data" novalidate>
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
    <input type="hidden" name="id" value="<?php echo $isEdit ? (int) $module['id'] : ''; ?>">

    <div class="modal-body clearfix">
        <div class="cc-brand-stack">
            <div class="cc-brand-logo-wrap cc-brand-full">
                <label class="cc-logo-tile" for="cc-module-logo-input" title="Upload module logo">
                    <img id="cc-module-logo-preview" src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" style="<?php echo $logoUrl ? '' : 'display:none;'; ?>">
                    <span id="cc-module-logo-placeholder" <?php echo $logoUrl ? 'style="display:none;"' : ''; ?>>Logo</span>
                    <input type="file" name="logo" id="cc-module-logo-input" accept="image/*" hidden>
                </label>
                <p class="cc-brand-logo-hint">Square logo · PNG / JPG / WEBP · stored in files/ControlCenter/modules/logos</p>
            </div>

            <div class="cc-field">
                <label>Module key <span class="text-danger">*</span></label>
                <input type="text" name="module_key" maxlength="80" pattern="[a-z][a-z0-9_]{1,79}"
                       value="<?php echo htmlspecialchars((string) ($module['module_key'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="asset_management" <?php echo $isEdit ? 'readonly' : 'required'; ?>>
            </div>
            <div class="cc-field">
                <label>Module name <span class="text-danger">*</span></label>
                <input type="text" name="module_name" maxlength="160" required
                       value="<?php echo htmlspecialchars((string) ($module['module_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="cc-field cc-brand-full">
                <label>Description</label>
                <textarea name="description" rows="2" maxlength="4000"><?php echo htmlspecialchars((string) ($module['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>
            <div class="cc-field">
                <label>Route</label>
                <input type="text" name="route_url" maxlength="180"
                       value="<?php echo htmlspecialchars((string) ($module['route_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="/erp">
            </div>
            <div class="cc-field">
                <label>Status</label>
                <select name="status" class="cc-select">
                    <?php foreach ($statuses as $value => $label) { ?>
                        <option value="<?php echo $value; ?>" <?php echo $currentStatus === $value ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="cc-field cc-brand-full">
                <label>User access method <span class="text-danger">*</span></label>
                <select name="access_provisioning" class="cc-select" required>
                    <?php foreach ($provisioningOptions as $value => $label) { ?>
                        <option value="<?php echo $value; ?>" <?php echo $currentProvisioning === $value ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <p class="cc-brand-id-hint">
                    <strong>Grant from Control Center</strong> appears in Add user access (TagLink, Production, Efactor ID).
                    <strong>Employee directory</strong> stays inside that app (HRMS, Sales, etc.).
                </p>
            </div>
            <div class="cc-field">
                <label>Sort order</label>
                <input type="number" name="sort_order" step="1"
                       value="<?php echo (int) ($module['sort_order'] ?? 0); ?>">
            </div>
            <div class="cc-field">
                <label>Applist tone</label>
                <select name="tone" class="cc-select">
                    <?php foreach (array('blue', 'purple', 'orange', 'green', 'teal') as $tone) { ?>
                        <option value="<?php echo $tone; ?>" <?php echo (($module['tone'] ?? 'blue') === $tone) ? 'selected' : ''; ?>><?php echo ucfirst($tone); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="cc-field">
                <label>Applist category</label>
                <select name="category" class="cc-select">
                    <?php foreach (array('operations', 'people', 'sales', 'management', 'utilities') as $cat) { ?>
                        <option value="<?php echo $cat; ?>" <?php echo (($module['category'] ?? 'operations') === $cat) ? 'selected' : ''; ?>><?php echo ucfirst($cat); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="cc-field cc-brand-full">
                <label>Launch URL template</label>
                <input type="text" name="launch_url_template" maxlength="500"
                       value="<?php echo htmlspecialchars((string) ($module['launch_url_template'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="{site}hrms/admin?user_id={user_id}&appuser={appuser}">
                <p class="cc-brand-id-hint">Placeholders: {site} {base} {user_id} {appuser}. Used by Applications.</p>
            </div>
            <div class="cc-field">
                <label class="cc-check"><input type="checkbox" name="pinned" value="1" <?php echo !empty($module['pinned']) ? 'checked' : ''; ?>> Pin on Applications</label>
            </div>
            <div class="cc-field">
                <label class="cc-check"><input type="checkbox" name="is_external" value="1" <?php echo !empty($module['is_external']) ? 'checked' : ''; ?>> External / special launch</label>
            </div>
            <div id="cc-module-msg" class="text-off cc-brand-full"></div>
        </div>
    </div>
    <div class="modal-footer cc-mini-footer">
        <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="cc-btn cc-btn-primary" id="cc-module-save"><?php echo $isEdit ? 'Update' : 'Save'; ?></button>
    </div>
</form>

<script>
(function () {
    var $form = $('#cc-module-form');
    if (!$form.length) { return; }
    var apiUrl = <?php echo json_encode($apiUrl); ?>;
    var saving = false;
    var $input = $('#cc-module-logo-input');
    var $preview = $('#cc-module-logo-preview');
    var $placeholder = $('#cc-module-logo-placeholder');

    function showMsg(text, ok) {
        $('#cc-module-msg').text(text || '').css('color', ok ? '' : '#b42318');
        if (window.CCNotify && text && !ok) { window.CCNotify.toast(text, 'error'); }
    }

    $input.on('change', function () {
        var file = this.files && this.files[0];
        if (!file) { return; }
        if (file.size > 12 * 1024 * 1024) {
            showMsg('Logo must be 12MB or smaller.', false);
            $input.val('');
            return;
        }
        if (!/^image\//i.test(file.type || '')) {
            showMsg('Choose an image file for the logo.', false);
            $input.val('');
            return;
        }
        var url = URL.createObjectURL(file);
        $preview.attr('src', url).show();
        $placeholder.hide();
        showMsg('', true);
    });

    $form.on('submit', function (e) {
        e.preventDefault();
        if (saving) { return; }
        if (!$form[0].checkValidity()) {
            $form[0].reportValidity();
            return;
        }
        saving = true;
        var $btn = $('#cc-module-save');
        $btn.prop('disabled', true).text('Saving…');
        showMsg('', true);
        var fd = new FormData($form[0]);
        $.ajax({
            url: apiUrl,
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (res) {
            if (res && res.success) {
                showMsg(res.message || 'Saved.', true);
                window.location = res.redirect || <?php echo json_encode(get_uri('control-center/modules')); ?>;
                return;
            }
            saving = false;
            $btn.prop('disabled', false).text(<?php echo json_encode($isEdit ? 'Update' : 'Save'); ?>);
            showMsg((res && res.message) ? res.message : 'Save failed.', false);
        }).fail(function (xhr) {
            saving = false;
            $btn.prop('disabled', false).text(<?php echo json_encode($isEdit ? 'Update' : 'Save'); ?>);
            var msg = 'Save failed';
            try {
                var j = JSON.parse(xhr.responseText);
                if (j && j.message) { msg = j.message; }
            } catch (err) {
                var text = (xhr.responseText || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                if (text) { msg = text.substring(0, 280); }
            }
            showMsg(msg, false);
        });
    });
})();
</script>
