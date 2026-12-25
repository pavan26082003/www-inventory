<?php
$brand = isset($brand) && is_array($brand) ? $brand : array();
$isEdit = !empty($brand['id']);
$apiUrl = get_uri('api/v1/control-center/save-brand');
$previewBrandCode = (string) ($previewBrandCode ?? ($brand['brand_id'] ?? $brand['brand_code'] ?? ''));

$brandLabel = (string) ($brand['name'] ?? ($brand['brand_name'] ?? ''));
$logoUrl = function_exists('control_center_brand_logo_url')
    ? control_center_brand_logo_url((string) ($brand['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($brand) : '')
    : '';
$serverDate = (string) ($brand['server_creation_date'] ?? '');
if (strlen($serverDate) >= 10) {
    $serverDate = substr($serverDate, 0, 10);
}
$memberCount = array_key_exists('server_member_count', $brand) && $brand['server_member_count'] !== null && $brand['server_member_count'] !== ''
    ? (string) $brand['server_member_count']
    : '0';
$ownerUserId = function_exists('control_center_brand_owner_id')
    ? (int) control_center_brand_owner_id($brand)
    : 0;
if ($ownerUserId <= 0) {
    $ownerUserId = (int) control_center_user_id_for_grid((string) ($brand['grid_id'] ?? ''));
}
if ($ownerUserId <= 0) {
    $rawOwnerUserId = trim((string) ($brand['user_id'] ?? ''), " \t\n\r\0\x0B'\"");
    if (ctype_digit($rawOwnerUserId)) {
        $ownerUserId = (int) $rawOwnerUserId;
    }
}
$ownerLabel = function_exists('control_center_user_display_label')
    ? control_center_user_display_label(array(
        'display_name' => $brand['owner_name'] ?? '',
        'email' => $brand['owner_email'] ?? '',
    ), $ownerUserId)
    : trim((string) ($brand['owner_name'] ?? ''));
if ($ownerLabel === '' && !empty($brand['owner_email'])) {
    $ownerLabel = trim((string) $brand['owner_email']);
}
$ownerGrid = $ownerUserId > 0 ? (string) control_center_grid_id_for_user($ownerUserId) : '';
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
} elseif ($ownerLabel === '' && $ownerUserId > 0) {
    $ownerLabel = 'Unmapped user';
}

if (!function_exists('cc_doc_name')) {
    function cc_doc_name($path)
    {
        $path = str_replace('\\', '/', (string) $path);
        if ($path === '') {
            return '';
        }
        $parts = explode('/', $path);
        return end($parts);
    }
}
?>

<form id="cc-brand-form" class="cc-mini-form cc-brand-form" enctype="multipart/form-data" novalidate>
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) ($brand['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="brand_code" id="cc-brand-code-value" value="<?php echo htmlspecialchars($previewBrandCode, ENT_QUOTES, 'UTF-8'); ?>">

    <div class="modal-body clearfix">
        <div class="cc-brand-stack">
            <div class="cc-brand-logo-wrap cc-brand-full">
                <label class="cc-logo-tile" for="cc-logo-input" title="Upload logo">
                    <img id="cc-logo-preview" src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" style="<?php echo $logoUrl ? '' : 'display:none;'; ?>">
                    <span id="cc-logo-placeholder" <?php echo $logoUrl ? 'style="display:none;"' : ''; ?>>Logo</span>
                    <input type="file" name="logo" id="cc-logo-input" accept="image/*" hidden>
                </label>
                <p class="cc-brand-logo-hint">PNG / JPG / SVG · saved in the brand Brand_Logo folder</p>
            </div>

            <div class="cc-field">
                <label>Brand ID</label>
                <div class="cc-brand-id-lock" title="System generated · not editable">
                    <span class="cc-brand-id-value" id="cc-brand-code-display"><?php echo htmlspecialchars($previewBrandCode !== '' ? $previewBrandCode : '—', ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <p class="cc-brand-id-hint"><?php echo $isEdit ? 'Permanent ID · cannot be changed' : 'Assigned only when you save · Cancel discards it'; ?></p>
            </div>

            <div class="cc-field">
                <label for="cc-brand-legacy-id">Legacy company ID</label>
                <input type="number" name="legacy_factor_brand_id" id="cc-brand-legacy-id" min="1" step="1" placeholder="Optional older numeric company id"
                       value="<?php echo htmlspecialchars((string) (($brand['legacy_factor_brand_id'] ?? '') !== '' && (int) ($brand['legacy_factor_brand_id'] ?? 0) > 0 ? (int) $brand['legacy_factor_brand_id'] : ''), ENT_QUOTES, 'UTF-8'); ?>">
                <p class="cc-brand-id-hint">Used only to match older access rows that still store a numeric company id.</p>
            </div>

            <div class="cc-field">
                <label for="cc-brand-name">Brand name <span class="text-danger">*</span></label>
                <input type="text" name="name" id="cc-brand-name" maxlength="100" required placeholder="Brand name"
                       value="<?php echo htmlspecialchars($brandLabel, ENT_QUOTES, 'UTF-8'); ?>"
                       autocomplete="off" spellcheck="false" autocapitalize="off"
                       data-original-name="<?php echo htmlspecialchars($brandLabel, ENT_QUOTES, 'UTF-8'); ?>"
                       aria-describedby="cc-brand-name-status">
                <p class="cc-brand-name-hint">Letters only. PAVAN, pavan, and Pavan are the same name.</p>
                <p id="cc-brand-name-status" class="cc-brand-name-status" hidden></p>
            </div>

            <div class="cc-field">
                <label for="cc-brand-legal">Legal name <span class="text-danger">*</span></label>
                <input type="text" name="legal_name" id="cc-brand-legal" maxlength="200" required placeholder="Registered legal entity"
                       value="<?php echo htmlspecialchars((string) ($brand['legal_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div id="cc-brand-duplicates" class="cc-dup-box" hidden></div>

            <div class="cc-field cc-owner-field">
                <label for="cc-brand-owner-search">Owner <span class="text-danger">*</span></label>
                <input type="hidden" name="grid_id" id="cc-brand-owner-id" value="<?php echo htmlspecialchars($ownerGrid, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="owner_grid_id" id="cc-brand-owner-current" value="<?php echo htmlspecialchars($ownerGrid, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="search" id="cc-brand-owner-search" value="<?php echo htmlspecialchars($ownerLabel, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search name, email, or grid id" autocomplete="off" required>
                <div id="cc-brand-owner-results" class="cc-owner-menu" hidden></div>
            </div>

            <div class="cc-field cc-brand-full">
                <label>Image path</label>
                <input type="text" name="img_path" maxlength="500" placeholder="Image URL or path"
                       value="<?php echo htmlspecialchars((string) ($brand['img_path'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Website URL</label>
                <input type="text" name="website_url" maxlength="255" placeholder="www.company.in"
                       value="<?php echo htmlspecialchars((string) ($brand['website_url'] ?? ($brand['website'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Industry</label>
                <input type="text" name="industry" maxlength="120" placeholder="Finance & Accounting"
                       value="<?php echo htmlspecialchars((string) ($brand['industry'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field cc-brand-full">
                <label>Social media</label>
                <input type="text" name="social_media" maxlength="255" placeholder="https://…"
                       value="<?php echo htmlspecialchars((string) ($brand['social_media'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Server URL</label>
                <input type="text" name="server_url" maxlength="255" placeholder="https://…"
                       value="<?php echo htmlspecialchars((string) ($brand['server_url'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>App download links</label>
                <input type="text" name="app_download_links" maxlength="255" placeholder="https://…"
                       value="<?php echo htmlspecialchars((string) ($brand['app_download_links'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Server name</label>
                <input type="text" name="server_name" maxlength="100"
                       value="<?php echo htmlspecialchars((string) ($brand['server_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Server type</label>
                <input type="text" name="server_type" maxlength="100"
                       value="<?php echo htmlspecialchars((string) ($brand['server_type'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Server creation date</label>
                <input type="date" name="server_creation_date" value="<?php echo htmlspecialchars($serverDate, ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Server member count</label>
                <input type="number" name="server_member_count" min="0" step="1" value="<?php echo htmlspecialchars($memberCount, ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Server verification status</label>
                <input type="text" name="server_verification_status" maxlength="100"
                       value="<?php echo htmlspecialchars((string) ($brand['server_verification_status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Server invite link</label>
                <input type="text" name="server_invite_link" maxlength="255" placeholder="https://…"
                       value="<?php echo htmlspecialchars((string) ($brand['server_invite_link'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field cc-brand-full">
                <label>Brand description</label>
                <textarea name="brand_description" rows="3" placeholder="Description"><?php echo htmlspecialchars((string) ($brand['brand_description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div class="cc-field">
                <label>Key products</label>
                <input type="text" name="key_products" maxlength="255"
                       value="<?php echo htmlspecialchars((string) ($brand['key_products'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Headquarters location</label>
                <input type="text" name="headquarters_location" maxlength="255"
                       value="<?php echo htmlspecialchars((string) ($brand['headquarters_location'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Parent company</label>
                <input type="text" name="parent_company" maxlength="255"
                       value="<?php echo htmlspecialchars((string) ($brand['parent_company'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Contact email</label>
                <input type="email" name="contact_email" maxlength="150" placeholder="info@company.in"
                       value="<?php echo htmlspecialchars((string) ($brand['contact_email'] ?? ($brand['email'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Phone</label>
                <input type="text" name="phone" maxlength="50" placeholder="+91 …"
                       value="<?php echo htmlspecialchars((string) ($brand['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field cc-brand-full">
                <label>Partnerships</label>
                <input type="text" name="partnerships" maxlength="255"
                       value="<?php echo htmlspecialchars((string) ($brand['partnerships'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Brand category</label>
                <input type="text" name="brand_category" maxlength="191"
                       value="<?php echo htmlspecialchars((string) ($brand['brand_category'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Year established</label>
                <input type="number" name="year_established" min="1800" max="2100" step="1" placeholder="2010"
                       value="<?php echo htmlspecialchars((string) ($brand['year_established'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>GSTIN</label>
                <input type="text" name="gstin" maxlength="30" placeholder="36ABCDE1234F1Z5"
                       value="<?php echo htmlspecialchars((string) ($brand['gstin'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Tax ID</label>
                <input type="text" name="tax_id" maxlength="40"
                       value="<?php echo htmlspecialchars((string) ($brand['tax_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>PAN</label>
                <input type="text" name="pan" maxlength="20" placeholder="AAAAA0000A"
                       value="<?php echo htmlspecialchars((string) ($brand['pan'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Aadhaar</label>
                <input type="text" name="aadhaar" maxlength="20" placeholder="XXXX XXXX XXXX"
                       value="<?php echo htmlspecialchars((string) ($brand['aadhaar'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-brand-doc-item cc-brand-full">
                <label class="cc-doc-card" for="cc-gst_doc">
                    <span class="cc-doc-card-label">GST document</span>
                    <span class="cc-doc-card-file" id="cc-gst_doc-name"><?php echo !empty($brand['gst_doc_path']) ? htmlspecialchars(cc_doc_name($brand['gst_doc_path']), ENT_QUOTES, 'UTF-8') : 'PDF / image'; ?></span>
                    <input type="file" name="gst_doc" id="cc-gst_doc" accept=".pdf,image/*">
                </label>
                <?php if (!empty($brand['gst_doc_path'])) { ?>
                    <a class="cc-doc-link" href="<?php echo htmlspecialchars(control_center_public_url($brand['gst_doc_path']), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">View</a>
                <?php } ?>
            </div>

            <div class="cc-field">
                <label>Contact person</label>
                <input type="text" name="contact_person" maxlength="160" placeholder="Name"
                       value="<?php echo htmlspecialchars((string) ($brand['contact_person'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field cc-brand-full">
                <label>Notes</label>
                <textarea name="notes" rows="2"><?php echo htmlspecialchars((string) ($brand['notes'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div class="cc-field">
                <label>Address line 1</label>
                <input type="text" name="address_line1" maxlength="255" placeholder="Registered office"
                       value="<?php echo htmlspecialchars((string) ($brand['address_line1'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Address line 2</label>
                <input type="text" name="address_line2" maxlength="255"
                       value="<?php echo htmlspecialchars((string) ($brand['address_line2'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>City</label>
                <input type="text" name="city" id="cc-brand-city" maxlength="120" placeholder="Hyderabad"
                       value="<?php echo htmlspecialchars((string) ($brand['city'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>State</label>
                <input type="text" name="state" maxlength="120" placeholder="Telangana"
                       value="<?php echo htmlspecialchars((string) ($brand['state'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Country</label>
                <input type="text" name="country" maxlength="120" placeholder="India"
                       value="<?php echo htmlspecialchars((string) ($brand['country'] ?? 'India'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Pincode</label>
                <input type="text" name="pincode" maxlength="30" placeholder="500081"
                       value="<?php echo htmlspecialchars((string) ($brand['pincode'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Timezone</label>
                <input type="text" name="timezone" maxlength="80" placeholder="Asia/Kolkata"
                       value="<?php echo htmlspecialchars((string) ($brand['timezone'] ?? 'Asia/Kolkata'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Status</label>
                <select name="status" class="form-control">
                    <?php foreach (array('active', 'inactive', 'suspended', 'archived') as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo (($brand['status'] ?? 'active') === $st) ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>

        <div id="cc-brand-form-msg" class="cc-form-msg" hidden></div>
        <canvas id="cc-logo-canvas" width="512" height="512" hidden></canvas>
    </div>

    <div class="modal-footer cc-mini-footer">
        <?php if ($isEdit) {
            $brandDeleteRef = trim((string) ($brand['brand_id'] ?? ($brand['brand_code'] ?? '')));
            if ($brandDeleteRef === '') {
                $brandDeleteRef = (string) ($brand['id'] ?? '');
            }
            $brandDeleteName = trim((string) $brandLabel);
            ?>
            <button type="button"
                class="cc-btn cc-btn-ghost cc-link-danger"
                data-cc-delete="brand"
                data-brand-id="<?php echo htmlspecialchars($brandDeleteRef, ENT_QUOTES, 'UTF-8'); ?>"
                data-title="Delete brand"
                data-cc-next="<?php echo htmlspecialchars(get_uri('control-center/brands'), ENT_QUOTES, 'UTF-8'); ?>"
                data-confirm="<?php echo htmlspecialchars('Delete ' . ($brandDeleteName !== '' ? $brandDeleteName : 'this brand') . '? Its branches, access, and subscriptions will be removed.', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
        <?php } ?>
        <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="cc-btn cc-btn-primary" id="cc-brand-save-btn"><?php echo $isEdit ? 'Update' : 'Save'; ?></button>
    </div>
</form>

<script type="text/javascript">
(function ($) {
    if (!$) { return; }
    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('custom-modal-lg cc-modal-wide').addClass('cc-modal-brand');
    $('#ajaxModal').css('z-index', 20050);
    $('.modal-backdrop').css('z-index', 20040);

    var apiUrl = <?php echo json_encode($apiUrl); ?>;
    var LOGO_SIZE = 512;
    var $form = $('#cc-brand-form');
    var $input = $('#cc-logo-input');
    var $preview = $('#cc-logo-preview');
    var $placeholder = $('#cc-logo-placeholder');
    var $msg = $('#cc-brand-form-msg');
    var $btn = $('#cc-brand-save-btn');
    var canvas = document.getElementById('cc-logo-canvas');
    var saving = false;

    ['gst_doc'].forEach(function (key) {
        $('#cc-' + key).on('change', function () {
            var file = this.files && this.files[0];
            $('#cc-' + key + '-name').text(file ? file.name : 'PDF / image');
        });
    });

    var dupUrl = <?php echo json_encode(get_uri('api/v1/control-center/check-duplicate')); ?>;
    var dupTimer = null;
    var nameTimer = null;
    var nameSeq = 0;
    var nameState = { status: '', available: false, checked: '' };
    var originalName = $.trim($('#cc-brand-name').attr('data-original-name') || '');

    function showMsg(text, ok) {
        $msg.text(text || '').toggleClass('is-error', !ok).toggleClass('is-ok', !!ok).prop('hidden', !text);
        if (window.CCNotify && text && !ok) { window.CCNotify.toast(text, 'error'); }
    }

    function clearBrandDup() {
        $('#cc-brand-duplicates').prop('hidden', true).empty();
    }

    function paintBrandDup(res) {
        var $box = $('#cc-brand-duplicates').empty();
        if (!res || !res.duplicate) {
            $box.prop('hidden', true);
            return;
        }
        $box.prop('hidden', false);
        $box.append($('<p class="cc-dup-copy"/>').text(res.message || 'This brand already exists.'));
        var existing = res.existing || [];
        if (existing.length && existing[0].name) {
            var note = 'Existing: ' + existing[0].name;
            if (existing[0].code) { note += ' · ' + existing[0].code; }
            if (existing[0].status) { note += ' · ' + existing[0].status; }
            $box.append($('<p class="cc-dup-existing"/>').text(note));
        }
        var suggestions = res.suggestions || [];
        if (suggestions.length) {
            var $chips = $('<div class="cc-dup-chips"/>');
            suggestions.forEach(function (item) {
                var value = typeof item === 'string' ? item : (item.value || item.label || '');
                var field = typeof item === 'string' ? (res.field || 'name') : (item.field || res.field || 'name');
                if (!value) { return; }
                $chips.append(
                    $('<button type="button" class="cc-dup-chip"/>')
                        .text(value)
                        .attr('data-value', value)
                        .attr('data-field', field)
                );
            });
            $box.append($('<p class="cc-dup-hint"/>').text('Use a suggested name'));
            $box.append($chips);
        }
    }

    function brandNameKey(value) {
        return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '');
    }

    function brandNameFormatMessage(value) {
        value = $.trim(String(value || '').replace(/\s+/g, ' '));
        if (!value) { return 'Enter a brand name.'; }
        if (/[0-9]/.test(value)) { return 'Brand name cannot contain numbers.'; }
        if (/[^A-Za-z ]/.test(value)) { return 'Brand name cannot contain symbols.'; }
        if (value.replace(/[^A-Za-z]/g, '').length < 2) { return 'Brand name must contain at least 2 letters.'; }
        if (!/^[A-Za-z]+(?: [A-Za-z]+)*$/.test(value)) { return 'Brand name can use letters and spaces only.'; }
        return '';
    }

    function setNameStatus(status, message) {
        var $status = $('#cc-brand-name-status');
        $status.removeClass('is-checking is-available is-taken is-invalid is-current');
        if (!message) {
            $status.prop('hidden', true).text('');
            return;
        }
        $status.addClass('is-' + status).prop('hidden', false).text(message);
    }

    function checkBrandName() {
        var raw = $('#cc-brand-name').val() || '';
        var name = $.trim(String(raw).replace(/\s+/g, ' '));
        var keepingCurrent = originalName !== '' && brandNameKey(name) === brandNameKey(originalName);
        nameState = { status: '', available: false, checked: name };
        if (!name) {
            setNameStatus('', '');
            return;
        }
        if (!keepingCurrent) {
            var formatMessage = brandNameFormatMessage(name);
            if (formatMessage) {
                nameState = { status: 'invalid', available: false, checked: name };
                setNameStatus('invalid', formatMessage);
                return;
            }
        }
        var seq = ++nameSeq;
        setNameStatus('checking', 'Checking availability…');
        $.post(dupUrl, {
            kind: 'brand',
            id: $form.find('input[name="id"]').val() || '',
            name: name,
            legal_name: '',
            city: ''
        }).done(function (res) {
            if (seq !== nameSeq) { return; }
            var status = (res && res.name_status) ? String(res.name_status) : '';
            var available = !!(res && res.available);
            var message = (res && res.name_message) ? String(res.name_message) : '';
            if (!status && res && res.duplicate) {
                status = 'taken';
                available = false;
                message = message || 'This brand name is taken. Capital and small letters are the same name.';
            }
            if (!status) {
                status = available ? 'available' : 'taken';
            }
            if (!message) {
                message = available ? 'Brand name is available.' : 'This brand name is taken. Capital and small letters are the same name.';
            }
            nameState = { status: status, available: available, checked: name };
            setNameStatus(status === 'current' ? 'available' : status, message);
            if (status === 'taken') {
                paintBrandDup(res);
            } else {
                clearBrandDup();
            }
        }).fail(function () {
            if (seq !== nameSeq) { return; }
            nameState = { status: 'invalid', available: false, checked: name };
            setNameStatus('invalid', 'Could not check this brand name. Try again.');
        });
    }

    function checkBrandDup() {
        var legal = $.trim($('#cc-brand-legal').val() || '');
        if (legal.length < 2) {
            if (nameState.status !== 'taken') { clearBrandDup(); }
            return;
        }
        $.post(dupUrl, {
            kind: 'brand',
            id: $form.find('input[name="id"]').val() || '',
            name: '',
            legal_name: legal,
            city: $('#cc-brand-city').val() || ''
        }).done(function (res) {
            if (res && res.duplicate && res.field === 'legal_name') {
                paintBrandDup(res);
            } else if (nameState.status !== 'taken') {
                clearBrandDup();
            }
        });
    }

    $('#cc-brand-name').on('input', function () {
        clearTimeout(nameTimer);
        nameTimer = setTimeout(checkBrandName, 320);
    }).on('blur', function () {
        var name = $.trim(String($(this).val() || '').replace(/\s+/g, ' '));
        $(this).val(name);
        checkBrandName();
    });
    $('#cc-brand-legal, #cc-brand-city').on('input', function () {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(checkBrandDup, 420);
    });
    if ($.trim($('#cc-brand-name').val() || '') !== '') {
        checkBrandName();
    }
    $form.on('click', '.cc-dup-chip', function () {
        var field = $(this).attr('data-field') || 'name';
        var value = $(this).attr('data-value') || '';
        var $input = field === 'legal_name' ? $('#cc-brand-legal') : $('#cc-brand-name');
        $input.val(value).trigger('focus');
        clearBrandDup();
        if (field === 'legal_name') {
            checkBrandDup();
        } else {
            checkBrandName();
        }
    });

    function fitSquare(img) {
        if (!canvas || !canvas.getContext) { return null; }
        var ctx = canvas.getContext('2d');
        canvas.width = LOGO_SIZE;
        canvas.height = LOGO_SIZE;
        ctx.clearRect(0, 0, LOGO_SIZE, LOGO_SIZE);
        var scale = Math.max(LOGO_SIZE / img.width, LOGO_SIZE / img.height);
        var nw = img.width * scale, nh = img.height * scale;
        ctx.drawImage(img, (LOGO_SIZE - nw) / 2, (LOGO_SIZE - nh) / 2, nw, nh);
        return canvas;
    }

    $input.on('change', function () {
        var file = this.files && this.files[0];
        if (!file) { return; }
        if (file.size > 12 * 1024 * 1024) {
            showMsg('Logo must be 12MB or smaller.', false);
            $input.val('');
            return;
        }
        var reader = new FileReader();
        reader.onload = function (ev) {
            var img = new Image();
            img.onload = function () {
                var c = fitSquare(img);
                var src = c ? c.toDataURL('image/png') : ev.target.result;
                $preview.attr('src', src).show();
                $placeholder.hide();
                if (c && c.toBlob) {
                    c.toBlob(function (blob) {
                        if (!blob) { return; }
                        try {
                            var dt = new DataTransfer();
                            dt.items.add(new File([blob], 'brand-logo-512.png', { type: 'image/png' }));
                            $input[0].files = dt.files;
                        } catch (e) {}
                    }, 'image/png');
                }
            };
            img.onerror = function () {
                $preview.attr('src', URL.createObjectURL(file)).show();
                $placeholder.hide();
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });

    var ownerSearchUrl = <?php echo json_encode(get_uri('api/v1/control-center/search-users')); ?>;
    var ownerTimer = null;
    function hideOwnerMenu() {
        $('#cc-brand-owner-results').prop('hidden', true).empty();
    }
    $('#cc-brand-owner-search').on('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); }
    }).on('input', function () {
        $('#cc-brand-owner-id, #cc-brand-owner-current').val('');
        var q = $.trim($(this).val());
        clearTimeout(ownerTimer);
        if (q.length < 1) {
            hideOwnerMenu();
            return;
        }
        ownerTimer = setTimeout(function () {
            $.getJSON(ownerSearchUrl, { q: q }).done(function (res) {
                var rows = (res && res.data && res.data.users) ? res.data.users : [];
                var $box = $('#cc-brand-owner-results').empty().prop('hidden', false);
                if (!rows.length) {
                    $box.html('<div class="cc-user-empty">No users found.</div>');
                    return;
                }
                function esc(value) {
                    return $('<span/>').text(value == null ? '' : String(value)).html();
                }
                rows.forEach(function (u) {
                    var name = $.trim(u.display_name || '') || u.grid_id || '';
                    var email = u.email || '';
                    var label = email ? (name + ' · ' + email) : name;
                    var html = '<button type="button" class="cc-brand-owner-item" data-id="' + esc(u.grid_id) + '" data-label="' + esc(label) + '">'
                        + '<span class="cc-owner-copy"><strong>' + esc(name) + '</strong>'
                        + (email ? '<small>' + esc(email) + '</small>' : '')
                        + '</span><span class="cc-owner-id">' + esc(u.grid_id) + '</span></button>';
                    $box.append(html);
                });
            });
        }, 250);
    });
    $form.on('click', '.cc-brand-owner-item', function () {
        var id = $(this).attr('data-id');
        $('#cc-brand-owner-id, #cc-brand-owner-current').val(id);
        $('#cc-brand-owner-search').val($(this).attr('data-label'));
        hideOwnerMenu();
    });

    $form.on('submit', function (e) {
        e.preventDefault();
        if (saving) { return; }
        var brandIsEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;
        var typedName = $.trim(String($('#cc-brand-name').val() || '').replace(/\s+/g, ' '));
        $('#cc-brand-name').val(typedName);
        var keepingCurrent = brandIsEdit && originalName !== '' && brandNameKey(typedName) === brandNameKey(originalName);
        if (!keepingCurrent) {
            var formatMessage = brandNameFormatMessage(typedName);
            if (formatMessage) {
                setNameStatus('invalid', formatMessage);
                showMsg(formatMessage, false);
                $('#cc-brand-name').trigger('focus');
                return;
            }
        }
        if (nameState.checked === typedName && !nameState.available) {
            var blocked = $('#cc-brand-name-status').text() || 'This brand name cannot be used.';
            setNameStatus(nameState.status || 'taken', blocked);
            showMsg(blocked, false);
            $('#cc-brand-name').trigger('focus');
            return;
        }
        if (!nameState.available || nameState.checked !== typedName) {
            checkBrandName();
            showMsg('Wait until the brand name check finishes.', false);
            $('#cc-brand-name').trigger('focus');
            return;
        }
        if (!$('#cc-brand-owner-id').val() && !brandIsEdit) {
            showMsg('Search and select an owner.', false);
            $('#cc-brand-owner-search').trigger('focus');
            return;
        }
        saving = true;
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
                /* Force first-branch only for brand CREATE — never on edit/update. */
                var isEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;
                var formId = $.trim(String($form.find('input[name="id"]').val() || ''));
                var isCreate = !isEdit && formId === '' && res.requires_branch === true;
                if (isCreate) {
                    var brandKey = String(res.brand_code || res.id || '').trim();
                    if (brandKey && window.CCMandatoryBranch) {
                        if (window.CCNotify) { window.CCNotify.toast(res.message || 'Brand created.', 'success'); }
                        window.CCMandatoryBranch.start({
                            brandId: brandKey,
                            brandNumericId: res.id,
                            formUrl: res.branch_form_url || <?php echo json_encode(get_uri('control-center/modal-form-branch')); ?>,
                            redirectAfter: res.redirect || <?php echo json_encode(get_uri('control-center/brands')); ?>
                        });
                        return;
                    }
                }
                if (window.CCNotify) {
                    window.CCNotify.go(res.redirect || window.location.href, res.message || 'Saved.', 'success');
                    return;
                }
                if (res.redirect) {
                    window.location = res.redirect;
                    return;
                }
                location.reload();
                return;
            }
            paintBrandDup(res);
            showMsg((res && res.message) ? res.message : 'Save failed.', false);
        }).fail(function (xhr) {
            var msg = 'Save failed';
            try {
                var j = JSON.parse(xhr.responseText);
                if (j && j.message) {
                    msg = (typeof j.message === 'string') ? j.message : JSON.stringify(j.message);
                }
            } catch (err) {
                var text = (xhr.responseText || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                if (text) { msg = text.substring(0, 280); }
            }
            showMsg(msg, false);
        }).always(function () {
            saving = false;
            $btn.prop('disabled', false).text(<?php echo json_encode($isEdit ? 'Update' : 'Save'); ?>);
        });
    });

    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
