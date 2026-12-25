<?php
$brands = isset($brands) && is_array($brands) ? $brands : array();
$branch = isset($branch) && is_array($branch) ? $branch : array();
$selectedBrandId = isset($selectedBrandId)
    ? control_center_normalize_brand_id($selectedBrandId)
    : control_center_normalize_brand_id($branch['brand_id'] ?? '');
$isEdit = !empty($branch['id']);
$mandatory = !empty($mandatory) && !$isEdit;
$brandLocked = $isEdit || ($mandatory && $selectedBrandId !== '');
$apiUrl = get_uri('api/v1/control-center/save-branch');
$previewUrl = get_uri('api/v1/control-center/preview-branch-code');
$systemId = (string) ($branch['id'] ?? '');
$manualCode = (string) ($branch['branch_code'] ?? '');
?>

<form id="cc-branch-form" class="cc-mini-form cc-brand-form cc-branch-form<?php echo $mandatory ? ' is-mandatory' : ''; ?>" enctype="multipart/form-data" novalidate>
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($systemId, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($mandatory) { ?>
        <input type="hidden" name="mandatory_after_brand" value="1">
    <?php } ?>

    <div class="modal-body clearfix">
        <?php if ($mandatory) { ?>
            <div class="cc-mandatory-banner" role="status">
                Brand created. Create the first branch to continue — this step is required.
            </div>
        <?php } ?>
        <div class="cc-branch-section">
            <p class="cc-branch-section-label">Branch</p>
            <div class="cc-brand-stack">
            <div class="cc-field">
                <label>Brand <span class="text-danger">*</span></label>
                <select name="brand_id" id="cc-branch-brand-id" class="cc-branch-brand-native" <?php echo $brandLocked ? 'disabled' : ''; ?>>
                    <option value="">Select brand</option>
                    <?php
                    $brandOptionSeen = false;
                    foreach ($brands as $b) {
                        $label = function_exists('control_center_clean_label')
                            ? control_center_clean_label($b['brand_name'] ?? ($b['name'] ?? ''))
                            : trim((string) ($b['brand_name'] ?? ($b['name'] ?? '')));
                        if ($label === '') {
                            $label = 'Brand';
                        }
                        // Branches store brands.brand_id (BR…) only — skip brands without a public code.
                        $bid = control_center_normalize_brand_id($b['brand_code'] ?? ($b['brand_id'] ?? ''));
                        if ($bid === '' || ctype_digit($bid)) {
                            continue;
                        }
                        $logo = function_exists('control_center_brand_logo_url')
                            ? control_center_brand_logo_url((string) ($b['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($b) : '')
                            : '';
                        $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $label), 0, 1));
                        if ($initial === '') {
                            $initial = 'B';
                        }
                        $selected = ($bid !== '' && $bid === $selectedBrandId);
                        if ($selected) {
                            $brandOptionSeen = true;
                        }
                        ?>
                        <option value="<?php echo htmlspecialchars($bid, ENT_QUOTES, 'UTF-8'); ?>"
                                data-logo="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>"
                                data-initial="<?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?>"
                                data-name="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>"
                                data-code="<?php echo htmlspecialchars($bid, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $selected ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label . ' · ' . $bid, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php }
                    if (!$brandOptionSeen && $selectedBrandId !== '' && !ctype_digit($selectedBrandId)) {
                        $selectedBrand = isset($selectedBrand) && is_array($selectedBrand) ? $selectedBrand : array();
                        $forcedLabel = function_exists('control_center_clean_label')
                            ? control_center_clean_label($selectedBrand['brand_name'] ?? ($selectedBrand['name'] ?? ''))
                            : trim((string) ($selectedBrand['brand_name'] ?? ($selectedBrand['name'] ?? '')));
                        if ($forcedLabel === '') {
                            $forcedLabel = 'Brand';
                        }
                        $forcedLogo = function_exists('control_center_brand_logo_url')
                            ? control_center_brand_logo_url((string) ($selectedBrand['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($selectedBrand) : '')
                            : '';
                        $forcedInitial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $forcedLabel), 0, 1));
                        if ($forcedInitial === '') {
                            $forcedInitial = 'B';
                        }
                        ?>
                        <option value="<?php echo htmlspecialchars($selectedBrandId, ENT_QUOTES, 'UTF-8'); ?>"
                                data-logo="<?php echo htmlspecialchars($forcedLogo, ENT_QUOTES, 'UTF-8'); ?>"
                                data-initial="<?php echo htmlspecialchars($forcedInitial, ENT_QUOTES, 'UTF-8'); ?>"
                                data-name="<?php echo htmlspecialchars($forcedLabel, ENT_QUOTES, 'UTF-8'); ?>"
                                data-code="<?php echo htmlspecialchars($selectedBrandId, ENT_QUOTES, 'UTF-8'); ?>"
                                selected>
                            <?php echo htmlspecialchars($forcedLabel . ' · ' . $selectedBrandId, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php } ?>
                </select>
                <div class="cc-brand-pick <?php echo $brandLocked ? 'is-locked' : ''; ?>" id="cc-branch-brand-pick">
                    <button type="button" class="cc-brand-pick-btn" id="cc-branch-brand-btn" <?php echo $brandLocked ? 'disabled' : ''; ?> aria-haspopup="listbox" aria-expanded="false">
                        <span class="cc-brand-avatar cc-brand-pick-logo" id="cc-branch-brand-logo"><span>B</span></span>
                        <span class="cc-brand-pick-copy">
                            <span class="cc-brand-pick-name" id="cc-branch-brand-name">Select brand</span>
                            <span class="cc-brand-pick-code" id="cc-branch-brand-code" hidden></span>
                        </span>
                        <span class="cc-brand-pick-caret" aria-hidden="true"></span>
                    </button>
                    <div class="cc-brand-pick-menu" id="cc-branch-brand-menu" hidden role="listbox">
                        <div class="cc-brand-pick-search-wrap">
                            <input type="search" class="cc-brand-pick-search" id="cc-branch-brand-search" placeholder="Search brands…" autocomplete="off">
                        </div>
                        <div class="cc-brand-pick-list" id="cc-branch-brand-list"></div>
                        <p class="cc-brand-pick-empty" id="cc-branch-brand-empty" hidden>No brands match</p>
                    </div>
                </div>
                <?php if ($brandLocked) { ?>
                    <input type="hidden" name="brand_id" value="<?php echo htmlspecialchars($selectedBrandId, ENT_QUOTES, 'UTF-8'); ?>">
                <?php } ?>
            </div>

            <div class="cc-field">
                <label>Branch code <span class="text-danger">*</span></label>
                <input type="text" name="branch_code" id="cc-branch-code-input" maxlength="40" required
                       placeholder="e.g. ARICBH1"
                       pattern="[A-Za-z0-9]{2,40}"
                       title="Letters and numbers only, e.g. ARICBH1"
                       value="<?php echo htmlspecialchars($manualCode, ENT_QUOTES, 'UTF-8'); ?>">
                <p class="cc-brand-id-hint">Short code you enter · unique per brand</p>
            </div>

            <div class="cc-field">
                <label>Branch ID</label>
                <div class="cc-brand-id-lock <?php echo $systemId === '' && !$isEdit ? 'is-waiting' : 'is-ready'; ?>" id="cc-branch-id-lock" title="System generated · BH + year + 8 · not editable">
                    <span class="cc-brand-id-value" id="cc-branch-id-display"><?php
                        if ($systemId !== '') {
                            echo htmlspecialchars($systemId, ENT_QUOTES, 'UTF-8');
                        } elseif ($isEdit) {
                            echo '—';
                        } else {
                            echo 'Assigned on save';
                        }
                    ?></span>
                    <span class="cc-branch-id-spinner" id="cc-branch-id-spinner" hidden></span>
                </div>
                <p class="cc-brand-id-hint" id="cc-branch-id-hint"><?php
                    echo $isEdit
                        ? 'Permanent system ID · cannot be changed'
                        : 'System ID (BH…) is created automatically when you save';
                ?></p>
            </div>

            <div class="cc-field">
                <label for="cc-branch-name">Branch name <span class="text-danger">*</span></label>
                <input type="text" name="branch_name" id="cc-branch-name" maxlength="160" required placeholder="Branch name"
                       value="<?php echo htmlspecialchars((string) ($branch['branch_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                       autocomplete="off" spellcheck="false"
                       data-original-name="<?php echo htmlspecialchars((string) ($branch['branch_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                       aria-describedby="cc-branch-name-status">
                <p class="cc-brand-name-hint">Unique inside this brand. Head Office and head office are the same name.</p>
                <p id="cc-branch-name-status" class="cc-brand-name-status" hidden></p>
            </div>

            <div id="cc-branch-duplicates" class="cc-dup-box cc-brand-full" hidden></div>

            <div class="cc-field">
                <label>Email</label>
                <input type="email" name="email" maxlength="160" placeholder="branch@company.in"
                       value="<?php echo htmlspecialchars((string) ($branch['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Phone</label>
                <input type="text" name="phone" maxlength="50" placeholder="+91 …"
                       value="<?php echo htmlspecialchars((string) ($branch['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Status</label>
                <select name="status" class="form-control">
                    <?php foreach (array('active', 'inactive', 'archived') as $st) { ?>
                        <option value="<?php echo $st; ?>" <?php echo (($branch['status'] ?? 'active') === $st) ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="cc-field">
                <label>Head office</label>
                <div class="cc-branch-switch-row">
                    <span class="cc-branch-switch-note">Primary HQ for this brand</span>
                    <label class="cc-branch-switch" title="Head office">
                        <input type="checkbox" name="is_head_office" value="1" <?php echo !empty($branch['is_head_office']) ? 'checked' : ''; ?>>
                        <span class="cc-branch-switch-ui" aria-hidden="true"></span>
                    </label>
                </div>
            </div>

            </div>
        </div>

        <div class="cc-branch-section">
            <p class="cc-branch-section-label">Location</p>
            <div class="cc-brand-stack">
            <div class="cc-field cc-brand-full">
                <label>Address</label>
                <input type="text" name="address_line1" maxlength="255" placeholder="Street / building"
                       value="<?php echo htmlspecialchars((string) ($branch['address_line1'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>City</label>
                <input type="text" name="city" id="cc-branch-city" maxlength="120" placeholder="Hyderabad"
                       value="<?php echo htmlspecialchars((string) ($branch['city'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>State</label>
                <input type="text" name="state" maxlength="120" placeholder="Telangana"
                       value="<?php echo htmlspecialchars((string) ($branch['state'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>PIN</label>
                <input type="text" name="postal_code" maxlength="30" placeholder="500081"
                       value="<?php echo htmlspecialchars((string) ($branch['pincode'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <div class="cc-field">
                <label>Country</label>
                <input type="text" name="country" maxlength="120" placeholder="India"
                       value="<?php echo htmlspecialchars((string) ($branch['country'] ?? 'India'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            </div>
        </div>

        <div id="cc-branch-form-msg" class="cc-form-msg" hidden></div>
    </div>

    <div class="modal-footer cc-mini-footer">
        <?php if ($isEdit) {
            $branchDeleteName = trim((string) ($branch['branch_name'] ?? ''));
            ?>
            <button type="button"
                class="cc-btn cc-btn-ghost cc-link-danger"
                data-cc-delete="branch"
                data-branch-id="<?php echo htmlspecialchars($systemId, ENT_QUOTES, 'UTF-8'); ?>"
                data-title="Delete branch"
                data-confirm="<?php echo htmlspecialchars('Delete ' . ($branchDeleteName !== '' ? $branchDeleteName : 'this branch') . '? Access and subscriptions for this branch will be removed.', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
        <?php } ?>
        <?php if (!$mandatory) { ?>
            <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <?php } ?>
        <button type="submit" class="cc-btn cc-btn-primary" id="cc-branch-save-btn" <?php echo (!$isEdit && $selectedBrandId === '') ? 'disabled' : ''; ?>>
            <?php echo $isEdit ? 'Update' : ($mandatory ? 'Create branch' : 'Save'); ?>
        </button>
    </div>
</form>

<script type="text/javascript">
(function ($) {
    if (!$) { return; }
    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('custom-modal-lg cc-modal-wide cc-modal-brand').addClass('cc-modal-branch');
    $('#ajaxModal').css('z-index', 20050);
    $('.modal-backdrop').css('z-index', 20040);

    var apiUrl = <?php echo json_encode($apiUrl); ?>;
    var isEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;
    var isMandatory = <?php echo $mandatory ? 'true' : 'false'; ?>;
    var brandLocked = <?php echo $brandLocked ? 'true' : 'false'; ?>;

    var $form = $('#cc-branch-form');
    var $brand = $('#cc-branch-brand-id');
    var $codeInput = $('#cc-branch-code-input');
    var $msg = $('#cc-branch-form-msg');
    var $btn = $('#cc-branch-save-btn');
    var saving = false;

    if (isMandatory) {
        $('#ajaxModalTitle').text('Create first branch');
        $('#ajaxModal .btn-close, #ajaxModal .close').hide();
        if (window.CCMandatoryBranch) {
            window.CCMandatoryBranch.active = true;
            if (!window.CCMandatoryBranch.ctx) {
                window.CCMandatoryBranch.ctx = { brandId: String($brand.val() || '') };
            }
        }
        $('#ajaxModal').off('hide.bs.modal.ccMandatory').on('hide.bs.modal.ccMandatory', function (e) {
            if (window.CCMandatoryBranch && window.CCMandatoryBranch.active) {
                e.preventDefault();
                e.stopImmediatePropagation();
                return false;
            }
        });
    }

    var dupUrl = <?php echo json_encode(get_uri('api/v1/control-center/check-duplicate')); ?>;
    var dupTimer = null;
    var nameSeq = 0;
    var nameState = { status: '', available: false, checked: '', brand: '' };
    var originalBranchName = $.trim($('#cc-branch-name').attr('data-original-name') || '');

    function branchNameKey(value) {
        return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '');
    }

    function setBranchNameStatus(status, message) {
        var $status = $('#cc-branch-name-status');
        $status.removeClass('is-checking is-available is-taken is-invalid is-current');
        if (!message) {
            $status.prop('hidden', true).text('');
            return;
        }
        $status.addClass('is-' + status).prop('hidden', false).text(message);
    }

    function showMsg(text, ok) {
        if (window.CCNotify && text && !ok) { window.CCNotify.toast(text, 'error'); }
        $msg.text(text || '').toggleClass('is-error', !ok).toggleClass('is-ok', !!ok).prop('hidden', !text);
    }

    function clearBranchDup() {
        $('#cc-branch-duplicates').prop('hidden', true).empty();
    }

    function paintBranchDup(res) {
        var $box = $('#cc-branch-duplicates').empty();
        if (!res || !res.duplicate) {
            $box.prop('hidden', true);
            return;
        }
        $box.prop('hidden', false);
        $box.append($('<p class="cc-dup-copy"/>').text(res.message || 'This branch already exists.'));
        var existing = res.existing || [];
        if (existing.length && (existing[0].name || existing[0].code)) {
            var note = 'Existing: ' + (existing[0].name || 'Branch');
            if (existing[0].code) { note += ' · ' + existing[0].code; }
            if (existing[0].status) { note += ' · ' + existing[0].status; }
            $box.append($('<p class="cc-dup-existing"/>').text(note));
        }
        var suggestions = res.suggestions || [];
        if (suggestions.length) {
            var $chips = $('<div class="cc-dup-chips"/>');
            suggestions.forEach(function (item) {
                var value = typeof item === 'string' ? item : (item.value || item.label || '');
                var field = typeof item === 'string' ? (res.field || 'branch_name') : (item.field || res.field || 'branch_name');
                if (!value) { return; }
                $chips.append(
                    $('<button type="button" class="cc-dup-chip"/>')
                        .text(value)
                        .attr('data-value', value)
                        .attr('data-field', field)
                );
            });
            $box.append($('<p class="cc-dup-hint"/>').text('Suggestions'));
            $box.append($chips);
        }
    }

    function checkBranchDup() {
        var name = $.trim($('#cc-branch-name').val() || '');
        var code = $.trim($codeInput.val() || '');
        var brandId = $.trim($brand.val() || '');
        nameState = { status: '', available: false, checked: name, brand: brandId };
        if (!name) {
            setBranchNameStatus('', '');
            if (code.length < 2) {
                clearBranchDup();
            }
            return;
        }
        if (!brandId) {
            setBranchNameStatus('invalid', 'Select a brand to check this branch name.');
            return;
        }
        var seq = ++nameSeq;
        setBranchNameStatus('checking', 'Checking availability…');
        $.post(dupUrl, {
            kind: 'branch',
            id: $form.find('input[name="id"]').val() || '',
            brand_id: brandId,
            branch_name: name,
            branch_code: code,
            city: $('#cc-branch-city').val() || ''
        }).done(function (res) {
            if (seq !== nameSeq) { return; }
            var status = (res && res.name_status) ? String(res.name_status) : '';
            var available = !!(res && res.available);
            var message = (res && res.name_message) ? String(res.name_message) : '';
            if (!status && res && res.duplicate && res.field === 'branch_name') {
                status = 'taken';
                available = false;
            }
            if (!status) {
                status = available ? 'available' : 'taken';
            }
            if (!message) {
                message = available
                    ? 'Branch name is available in this brand.'
                    : 'This branch name is already used in this brand.';
            }
            nameState = { status: status, available: available, checked: name, brand: brandId };
            setBranchNameStatus(status === 'current' ? 'available' : status, message);
            paintBranchDup(res);
        }).fail(function () {
            if (seq !== nameSeq) { return; }
            nameState = { status: 'invalid', available: false, checked: name, brand: brandId };
            setBranchNameStatus('invalid', 'Could not check this branch name. Try again.');
        });
    }

    $('#cc-branch-name, #cc-branch-city').on('input', function () {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(checkBranchDup, 320);
    });
    $codeInput.on('blur', function () {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(checkBranchDup, 180);
    });
    $brand.on('change', function () {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(checkBranchDup, 180);
    });
    if ($.trim($('#cc-branch-name').val() || '') !== '') {
        checkBranchDup();
    }
    $form.on('click', '.cc-dup-chip', function () {
        var field = $(this).attr('data-field') || 'branch_name';
        var value = $(this).attr('data-value') || '';
        if (field === 'branch_code') {
            $codeInput.val(value).trigger('input').trigger('focus');
        } else {
            $('#cc-branch-name').val(value).trigger('focus');
        }
        clearBranchDup();
        checkBranchDup();
    });

    function syncSaveEnabled() {
        if (isEdit) {
            $btn.prop('disabled', false);
            return;
        }
        var brandOk = !!$.trim($brand.val() || '');
        var codeOk = !!$.trim($codeInput.val() || '');
        $btn.prop('disabled', !(brandOk && codeOk));
    }

    $brand.on('change', syncSaveEnabled);
    (function paintBrandPick() {
        var $btn = $('#cc-branch-brand-btn');
        var $menu = $('#cc-branch-brand-menu');
        var $list = $('#cc-branch-brand-list');
        var $empty = $('#cc-branch-brand-empty');
        var $search = $('#cc-branch-brand-search');
        var $logo = $('#cc-branch-brand-logo');
        var $name = $('#cc-branch-brand-name');
        var $code = $('#cc-branch-brand-code');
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
            if (code) {
                $code.text(code).prop('hidden', false);
            } else {
                $code.attr('hidden', true).text('');
            }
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
                var hay = String($(this).attr('data-search') || '');
                var ok = !q || hay.indexOf(q) !== -1;
                $(this).toggle(ok);
                if (ok) { shown++; }
            });
            $empty.prop('hidden', shown > 0);
        }
        function closeMenu() {
            $menu.prop('hidden', true);
            $btn.attr('aria-expanded', 'false');
        }
        function openMenu() {
            placeMenu();
            $menu.prop('hidden', false);
            $btn.attr('aria-expanded', 'true');
            $search.val('');
            filterMenu('');
            setTimeout(function () { $search.trigger('focus'); }, 0);
        }
        face($brand.find('option:selected'));
        if (isEdit || brandLocked) { return; }
        buildMenu();
        function placeMenu() {
            // Menu is CSS-anchored under .cc-brand-pick (absolute); clear any stale inline coords.
            $menu.css({ top: '', left: '', right: '', width: '' });
        }
        $btn.on('click', function () {
            if ($menu.prop('hidden')) { openMenu(); } else { closeMenu(); }
        });
        $search.on('input', function () { filterMenu(this.value); });
        $search.on('keydown', function (e) {
            if (e.key === 'Escape') { closeMenu(); $btn.trigger('focus'); }
        });
        $menu.on('click', '.cc-brand-pick-opt', function () {
            $list.find('.cc-brand-pick-opt').removeClass('is-selected');
            $(this).addClass('is-selected');
            $brand.val($(this).attr('data-value')).trigger('change');
            face($brand.find('option:selected'));
            closeMenu();
        });
        $(document).on('click.ccBrandPick', function (e) {
            if (!$(e.target).closest('#cc-branch-brand-pick').length) {
                closeMenu();
            }
        });
        $(window).on('resize.ccBrandPick scroll.ccBrandPick', function () {
            if (!$menu.prop('hidden')) { placeMenu(); }
        });
    })();
    $codeInput.on('input', function () {
        this.value = String(this.value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
        syncSaveEnabled();
        clearTimeout(dupTimer);
        dupTimer = setTimeout(checkBranchDup, 420);
    });
    syncSaveEnabled();

    $form.on('submit', function (e) {
        e.preventDefault();
        if (saving) { return; }
        if (!$.trim($brand.val() || '')) {
            showMsg('Select a brand.', false);
            return;
        }
        var typedBranchName = $.trim($('#cc-branch-name').val() || '');
        var typedBrandId = $.trim($brand.val() || '');
        if (!typedBranchName) {
            showMsg('Enter a branch name.', false);
            $('#cc-branch-name').trigger('focus');
            return;
        }
        if (nameState.checked === typedBranchName && nameState.brand === typedBrandId && !nameState.available) {
            var blocked = $('#cc-branch-name-status').text() || 'This branch name is already used in this brand.';
            showMsg(blocked, false);
            $('#cc-branch-name').trigger('focus');
            return;
        }
        if (!nameState.available || nameState.checked !== typedBranchName || nameState.brand !== typedBrandId) {
            checkBranchDup();
            showMsg('Wait until the branch name check finishes.', false);
            $('#cc-branch-name').trigger('focus');
            return;
        }
        if (!$.trim($codeInput.val() || '')) {
            showMsg('Enter a branch code (e.g. ARICBH1).', false);
            return;
        }
        if (!$form[0].checkValidity()) {
            $form[0].reportValidity();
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
                if (isMandatory && window.CCMandatoryBranch) {
                    if (window.CCNotify) { window.CCNotify.toast(res.message || 'Branch created.', 'success'); }
                    window.CCMandatoryBranch.complete({
                        brandId: String(res.brand_id || $brand.val() || ''),
                        branchId: String(res.id || ''),
                        branch_code: String(res.branch_code || res.id || ''),
                        redirect: res.redirect || ''
                    });
                    return;
                }
                try {
                    localStorage.setItem('cc_workspace_context', JSON.stringify({
                        brand_id: String(res.brand_id || $brand.val() || ''),
                        brand_code: String(res.brand_id || $brand.val() || ''),
                        branch_id: String(res.id || ''),
                        branch_code: String(res.branch_code || res.id || ''),
                        updated_at: Date.now()
                    }));
                } catch (err) {}
                if (window.CCNotify) {
                    window.CCNotify.go(res.redirect || window.location.href, res.message || 'Branch saved.', 'success');
                    return;
                }
                if (res.redirect) {
                    window.location = res.redirect;
                    return;
                }
                location.reload();
                return;
            }
            paintBranchDup(res);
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
            $btn.text(<?php echo json_encode($isEdit ? 'Update' : ($mandatory ? 'Create branch' : 'Save')); ?>);
            syncSaveEnabled();
        });
    });

    if (window.feather) { feather.replace(); }
})(window.jQuery);
</script>
