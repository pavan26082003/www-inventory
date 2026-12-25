<?php
$brands = isset($brands) && is_array($brands) ? $brands : array();
$owners = isset($owners) && is_array($owners) ? $owners : array();
$selectedBrandId = (int) ($selectedBrandId ?? 0);
$apiUrl = get_uri('api/v1/control-center/transfer-brand-owner');
$searchUrl = get_uri('api/v1/control-center/search-users');
?>
<form id="cc-owner-transfer-form" class="cc-mini-form cc-brand-form" novalidate>
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
    <div class="modal-body clearfix">
        <div class="cc-brand-stack">
            <div class="cc-field cc-brand-full">
                <label>Brand <span class="text-danger">*</span></label>
                <select name="brand_id" id="cc-owner-brand" class="form-control" required>
                    <option value="">Select brand</option>
                    <?php foreach ($brands as $brand) {
                        $id = (int) ($brand['id'] ?? 0);
                        $ownerId = function_exists('control_center_brand_owner_id')
                            ? control_center_brand_owner_id($brand)
                            : (function_exists('control_center_brand_owner_id') ? (int) control_center_brand_owner_id($brand) : 0);
                        $owner = $owners[$ownerId] ?? array();
                        $ownerLabel = function_exists('control_center_user_display_label')
                            ? control_center_user_display_label($owner, $ownerId)
                            : trim((string) ($owner['display_name'] ?? ($owner['email'] ?? '')));
                        $ownerGrid = $ownerId > 0 ? (string) control_center_grid_id_for_user($ownerId) : '';
                        if ($ownerGrid === '' || !preg_match('/^[A-Za-z0-9]{20}$/', $ownerGrid)) {
                            foreach (array('current_owner_grid_id', 'grid_id', 'created_by_grid_id') as $ownerGridKey) {
                                $candidate = trim((string) ($brand[$ownerGridKey] ?? ''));
                                if (preg_match('/^[A-Za-z0-9]{20}$/', $candidate)) {
                                    $ownerGrid = $candidate;
                                    break;
                                }
                            }
                        }
                        if ($ownerLabel === '' && $ownerGrid !== '') {
                            $ownerLabel = $ownerGrid;
                        } elseif ($ownerLabel === '' && $ownerId > 0) {
                            $ownerLabel = 'Unmapped user';
                        }
                        $name = (string) ($brand['brand_name'] ?? 'Brand');
                        $code = trim((string) ($brand['brand_code'] ?? ''));
                        ?>
                        <option value="<?php echo $id; ?>"
                                data-owner-id="<?php echo htmlspecialchars($ownerGrid, ENT_QUOTES, 'UTF-8'); ?>"
                                data-owner-label="<?php echo htmlspecialchars($ownerLabel, ENT_QUOTES, 'UTF-8'); ?>"
                                data-owner-email="<?php echo htmlspecialchars((string) ($owner['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $id === $selectedBrandId ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($name . ($code !== '' ? ' · ' . $code : ''), ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="cc-field cc-brand-full">
                <label>Current owner</label>
                <div id="cc-owner-current" class="text-off">Select a brand.</div>
            </div>
            <div class="cc-field cc-brand-full cc-grant-user-pick">
                <label>New owner <span class="text-danger">*</span></label>
                <input type="hidden" name="to_grid_id" id="cc-owner-user-id" value="">
                <div class="cc-user-pick">
                    <div class="cc-user-pick-search">
                        <input type="search" id="cc-owner-user-search" class="form-control" placeholder="Search name, email, or grid id" autocomplete="off">
                        <div id="cc-owner-user-results" class="cc-user-results" hidden role="listbox"></div>
                    </div>
                </div>
                <div id="cc-owner-user-picked" class="text-off"></div>
            </div>
            <div class="cc-field cc-brand-full">
                <label>Note</label>
                <input type="text" name="transfer_note" class="form-control" maxlength="500" placeholder="Why this brand is moving">
            </div>
            <div class="cc-field cc-brand-full">
                <label class="cc-check"><input type="checkbox" name="keep_previous_access" value="1" checked> Keep the previous owner's access</label>
            </div>
            <div id="cc-owner-msg" class="text-off cc-brand-full"></div>
        </div>
    </div>
    <div class="modal-footer cc-mini-footer">
        <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="cc-btn cc-btn-primary" id="cc-owner-save">Transfer</button>
    </div>
</form>
<script>
(function () {
    var $form = $('#cc-owner-transfer-form');
    if (!$form.length) { return; }
    var apiUrl = <?php echo json_encode($apiUrl); ?>;
    var searchUrl = <?php echo json_encode($searchUrl); ?>;
    var saving = false;
    var timer = null;

    function esc(value) {
        return $('<div/>').text(value || '').html();
    }
    function showCurrent() {
        var $opt = $('#cc-owner-brand option:selected');
        var ownerId = String($opt.data('owner-id') || '');
        if (!$opt.val()) {
            $('#cc-owner-current').text('Select a brand.');
            return;
        }
        if (!ownerId) {
            $('#cc-owner-current').text('No owner on record.');
            return;
        }
        var label = $opt.data('owner-label') || ownerId;
        var email = $opt.data('owner-email') || '';
        $('#cc-owner-current').text(label + (email ? ' · ' + email : '') + (label !== ownerId ? ' · ' + ownerId : ''));
    }
    function showMsg(text, ok) {
        $('#cc-owner-msg').text(text || '').css('color', ok ? '' : '#b42318');
        if (window.CCNotify && text && !ok) { window.CCNotify.toast(text, 'error'); }
    }

    $('#cc-owner-brand').on('change', showCurrent);
    showCurrent();

    $('#cc-owner-user-search').on('input', function () {
        var q = $.trim($(this).val());
        $('#cc-owner-user-id').val('');
        $('#cc-owner-user-picked').text('');
        clearTimeout(timer);
        if (q.length < 2) {
            $('#cc-owner-user-results').empty().prop('hidden', true);
            return;
        }
        timer = setTimeout(function () {
            $.getJSON(searchUrl, { q: q }).done(function (res) {
                var users = (res && res.data && res.data.users) ? res.data.users : [];
                var html = '';
                users.forEach(function (user) {
                    var name = $.trim(user.display_name || '') || user.grid_id || '';
                    html += '<button type="button" class="cc-user-item cc-owner-pick" data-id="' + esc(user.grid_id) + '" data-label="' + esc(name) + '" data-email="' + esc(user.email || '') + '">' +
                        esc(name) + (user.email ? ' · ' + esc(user.email) : '') + ' · ' + esc(user.grid_id) + '</button>';
                });
                $('#cc-owner-user-results').html(html || '<div class="cc-user-empty">No active users.</div>').prop('hidden', false);
            });
        }, 250);
    });

    $form.on('click', '.cc-owner-pick', function () {
        var id = $(this).data('id');
        var label = $(this).data('label') || '';
        var email = $(this).data('email') || '';
        $('#cc-owner-user-id').val(id);
        $('#cc-owner-user-search').val(label);
        $('#cc-owner-user-picked').text('Selected ' + label + (email ? ' · ' + email : '') + ' · ' + id);
        $('#cc-owner-user-results').empty().prop('hidden', true);
    });

    $form.on('submit', function (e) {
        e.preventDefault();
        if (saving) { return; }
        if (!$('#cc-owner-brand').val()) {
            showMsg('Select a brand.', false);
            return;
        }
        if (!$('#cc-owner-user-id').val()) {
            showMsg('Search and select the new owner.', false);
            return;
        }
        var currentId = String($('#cc-owner-brand option:selected').data('owner-id') || '');
        if (currentId && currentId === String($('#cc-owner-user-id').val())) {
            showMsg('That user already owns this brand.', false);
            return;
        }
        window.CCNotify.confirm({
            title: 'Transfer ownership',
            message: 'Transfer this brand to the selected user?',
            confirmText: 'Transfer',
            tone: 'danger'
        }).then(function (yes) {
        if (!yes) { return; }
        saving = true;
        var $btn = $('#cc-owner-save');
        $btn.prop('disabled', true).text('Transferring…');
        showMsg('', true);
        var fd = new FormData($form[0]);
        if (window.ccAttachCsrf) { window.ccAttachCsrf(fd); }
        $.ajax({
            url: apiUrl,
            method: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function (res) {
            if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(res); }
            if (res && res.success) {
                var ownerNext = res.redirect || <?php echo json_encode(get_uri('control-center/ownership')); ?>;
                if (window.CCNotify) { window.CCNotify.go(ownerNext, res.message || 'Ownership transferred.', 'success'); return; }
                window.location = ownerNext;
                return;
            }
            saving = false;
            $btn.prop('disabled', false).text('Transfer');
            showMsg((res && res.message) ? res.message : 'Transfer failed.', false);
        }).fail(function (xhr) {
            saving = false;
            $btn.prop('disabled', false).text('Transfer');
            var msg = 'Transfer failed';
            try {
                var j = JSON.parse(xhr.responseText);
                if (j && j.message) { msg = j.message; }
            } catch (err) {}
            showMsg(msg, false);
        });
    });
})();
</script>
