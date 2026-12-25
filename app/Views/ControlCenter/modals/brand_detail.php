<?php
$brand = isset($brand) && is_array($brand) ? $brand : array();
$owner = isset($owner) && is_array($owner) ? $owner : array();
$ccIsAdmin = !empty($ccIsAdmin);
$ccCanManage = !empty($ccCanManage);
$brandId = (string) ($brand['id'] ?? '');
$name = function_exists('control_center_clean_label')
    ? control_center_clean_label($brand['brand_name'] ?? ($brand['name'] ?? ''))
    : trim((string) ($brand['brand_name'] ?? ($brand['name'] ?? '')));
if ($name === '') {
    $name = 'Brand';
}
$publicCode = function_exists('control_center_clean_label')
    ? control_center_clean_label($brand['brand_id'] ?? ($brand['brand_code'] ?? ''))
    : trim((string) ($brand['brand_id'] ?? ($brand['brand_code'] ?? '')));
if ($publicCode === '' || $publicCode === $brandId) {
    $publicCode = '';
}
$logo = function_exists('control_center_brand_logo_url')
    ? control_center_brand_logo_url((string) ($brand['brandlogo'] ?? ''), function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($brand) : '')
    : '';
$initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 1));
if ($initial === '') {
    $initial = 'B';
}
$statusRaw = function_exists('control_center_clean_label')
    ? control_center_clean_label($brand['status'] ?? '')
    : trim((string) ($brand['status'] ?? ''));
$statusLabel = $statusRaw !== '' ? ucfirst($statusRaw) : 'Unknown';
$statusClass = function_exists('control_center_status_chip_class')
    ? control_center_status_chip_class($brand['status'] ?? '')
    : 'cc-chip';

$ownerId = (int) ($owner['id'] ?? (function_exists('control_center_brand_owner_id') ? control_center_brand_owner_id($brand) : 0));
if ($ownerId <= 0) {
    $ownerId = (int) control_center_user_id_for_grid((string) ($brand['grid_id'] ?? ''));
}
$ownerGrid = $ownerId > 0 ? (string) control_center_grid_id_for_user($ownerId) : '';
if ($ownerGrid === '') {
    $ownerGrid = trim((string) ($brand['current_owner_grid_id'] ?? ''));
}
$ownerEmail = trim((string) ($owner['email'] ?? ($brand['owner_email'] ?? '')));
$ownerName = function_exists('control_center_user_display_label')
    ? control_center_user_display_label(array(
        'display_name' => $owner['display_name'] ?? ($brand['owner_name'] ?? ''),
        'email' => $ownerEmail,
        'first_name' => $owner['first_name'] ?? '',
        'last_name' => $owner['last_name'] ?? '',
    ), $ownerId)
    : trim((string) ($owner['display_name'] ?? ($brand['owner_name'] ?? '')));
if ($ownerName === '' && $ownerEmail !== '') {
    $ownerName = $ownerEmail;
}
if ($ownerName === '' && $ownerId > 0) {
    $ownerName = $ownerGrid !== '' ? $ownerGrid : 'Unmapped user';
}
$ownerLine = $ownerName;
if ($ownerEmail !== '' && strcasecmp($ownerName, $ownerEmail) !== 0) {
    $ownerLine .= ' · ' . $ownerEmail;
}
if ($ownerGrid !== '' && strcasecmp($ownerName, $ownerGrid) !== 0) {
    $ownerLine .= ($ownerLine !== '' ? ' · ' : '') . $ownerGrid;
}

$show = function ($key) use ($brand) {
    $value = isset($brand[$key]) ? (string) $brand[$key] : '';
    if (function_exists('control_center_clean_label')) {
        $value = control_center_clean_label($value);
    } else {
        $value = trim($value, " \t\n\r\0\x0B\"'`");
    }
    if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
        return '';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
        $stamp = strtotime($value);
        if ($stamp) {
            return strlen($value) > 10 ? date('d M Y, H:i', $stamp) : date('d M Y', $stamp);
        }
    }
    return $value;
};

$docName = static function ($path) {
    $path = str_replace('\\', '/', (string) $path);
    if ($path === '') {
        return '';
    }
    $parts = explode('/', $path);
    return (string) end($parts);
};

$docHref = static function ($path) {
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^(https?://|/)#', $path)) {
        return $path;
    }
    return function_exists('control_center_public_url') ? control_center_public_url($path) : $path;
};

$field = static function ($label, $value, $opts = array()) {
    return array(
        'label' => $label,
        'value' => trim((string) $value),
        'wide' => !empty($opts['wide']),
        'type' => (string) ($opts['type'] ?? 'text'),
        'href' => (string) ($opts['href'] ?? ''),
        'mono' => !empty($opts['mono']),
    );
};

$website = $show('website_url');
if ($website === '') {
    $website = $show('website');
}
$email = $show('contact_email');
if ($email === '') {
    $email = $show('email');
}

$addressParts = array_filter(array(
    $show('address_line1'),
    $show('address_line2'),
    trim(implode(', ', array_filter(array($show('city'), $show('state'))))),
    trim(implode(' ', array_filter(array($show('pincode'), $show('country'))))),
));
$addressBlock = $addressParts ? implode("\n", $addressParts) : '';

$gstDoc = $show('gst_doc_path');
$panDoc = $show('pan_doc_path');
$aadhaarDoc = $show('aadhaar_doc_path');

$metaChips = array_values(array_filter(array(
    $show('industry'),
    $show('brand_category'),
    $show('year_established') !== '' ? 'Est. ' . $show('year_established') : '',
    $show('city'),
    $show('country'),
)));

$sections = array(
    'profile' => array(
        'label' => 'Profile',
        'blurb' => 'Identity and business profile',
        'fields' => array(
            $field('Brand name', $name),
            $field('Legal name', $show('legal_name')),
            $field('Brand ID', $publicCode, array('mono' => true)),
            $field('Internal ID', $brandId, array('mono' => true)),
            $field('Status', $statusLabel),
            $field('Industry', $show('industry')),
            $field('Category', $show('brand_category')),
            $field('Year established', $show('year_established')),
            $field('Parent company', $show('parent_company')),
            $field('Headquarters', $show('headquarters_location')),
            $field('Key products', $show('key_products'), array('wide' => true)),
            $field('Description', $show('brand_description'), array('wide' => true)),
            $field('Image path', $show('img_path'), array(
                'wide' => true,
                'type' => $show('img_path') !== '' ? 'link' : 'text',
                'href' => $docHref($show('img_path')),
            )),
        ),
    ),
    'contact' => array(
        'label' => 'Contact',
        'blurb' => 'People and channels',
        'fields' => array(
            $field('Contact person', $show('contact_person')),
            $field('Email', $email, array(
                'type' => $email !== '' ? 'email' : 'text',
                'href' => $email !== '' ? ('mailto:' . $email) : '',
            )),
            $field('Phone', $show('phone'), array(
                'type' => $show('phone') !== '' ? 'link' : 'text',
                'href' => $show('phone') !== '' ? ('tel:' . preg_replace('/\s+/', '', $show('phone'))) : '',
            )),
            $field('Website', $website, array(
                'type' => $website !== '' ? 'link' : 'text',
                'href' => $website !== '' ? (preg_match('#^https?://#i', $website) ? $website : ('https://' . $website)) : '',
            )),
            $field('Social media', $show('social_media'), array('wide' => true)),
            $field('Partnerships', $show('partnerships'), array('wide' => true)),
            $field('Notes', $show('notes'), array('wide' => true)),
        ),
    ),
    'address' => array(
        'label' => 'Address',
        'blurb' => 'Registered location',
        'fields' => array(
            $field('Full address', $addressBlock, array('wide' => true)),
            $field('Address line 1', $show('address_line1'), array('wide' => true)),
            $field('Address line 2', $show('address_line2'), array('wide' => true)),
            $field('City', $show('city')),
            $field('State', $show('state')),
            $field('Country', $show('country')),
            $field('Pincode', $show('pincode'), array('mono' => true)),
            $field('Timezone', $show('timezone')),
        ),
    ),
    'compliance' => array(
        'label' => 'Compliance',
        'blurb' => 'Tax IDs and documents',
        'fields' => array(
            $field('GSTIN', $show('gstin'), array('mono' => true)),
            $field('Tax ID', $show('tax_id'), array('mono' => true)),
            $field('PAN', $show('pan'), array('mono' => true)),
            $field('Aadhaar', $show('aadhaar'), array('mono' => true)),
            $field('GST document', $gstDoc !== '' ? $docName($gstDoc) : '', array(
                'type' => $gstDoc !== '' ? 'doc' : 'text',
                'href' => $docHref($gstDoc),
            )),
            $field('PAN document', $panDoc !== '' ? $docName($panDoc) : '', array(
                'type' => $panDoc !== '' ? 'doc' : 'text',
                'href' => $docHref($panDoc),
            )),
            $field('Aadhaar document', $aadhaarDoc !== '' ? $docName($aadhaarDoc) : '', array(
                'type' => $aadhaarDoc !== '' ? 'doc' : 'text',
                'href' => $docHref($aadhaarDoc),
            )),
        ),
    ),
    'server' => array(
        'label' => 'Server',
        'blurb' => 'Hosting and app links',
        'fields' => array(
            $field('Server name', $show('server_name')),
            $field('Server type', $show('server_type')),
            $field('Server URL', $show('server_url'), array(
                'wide' => true,
                'type' => $show('server_url') !== '' ? 'link' : 'text',
                'href' => $show('server_url'),
            )),
            $field('Invite link', $show('server_invite_link'), array(
                'wide' => true,
                'type' => $show('server_invite_link') !== '' ? 'link' : 'text',
                'href' => $show('server_invite_link'),
            )),
            $field('App download links', $show('app_download_links'), array(
                'wide' => true,
                'type' => $show('app_download_links') !== '' && preg_match('#^https?://#i', $show('app_download_links')) ? 'link' : 'text',
                'href' => $show('app_download_links'),
            )),
            $field('Verification', $show('server_verification_status')),
            $field('Created', $show('server_creation_date')),
            $field('Members', $show('server_member_count')),
        ),
    ),
    'record' => array(
        'label' => 'Record',
        'blurb' => 'Ownership and audit trail',
        'fields' => array(
            $field('Owner', $ownerLine, array('wide' => true)),
            $field('Owner grid ID', $ownerGrid !== '' ? $ownerGrid : $show('current_owner_grid_id'), array('mono' => true)),
            $field('Legacy brand ID', $show('legacy_factor_brand_id'), array('mono' => true)),
            $field('Created by', $show('created_by_grid_id'), array('mono' => true)),
            $field('Created', $show('created_at')),
            $field('Updated by', $show('updated_by_grid_id'), array('mono' => true)),
            $field('Updated', $show('updated_at')),
        ),
    ),
);

$filledCount = 0;
$totalCount = 0;
foreach ($sections as $section) {
    foreach ($section['fields'] as $row) {
        if (($row['label'] ?? '') === 'Full address') {
            continue;
        }
        $totalCount++;
        if (($row['value'] ?? '') !== '') {
            $filledCount++;
        }
    }
}
$completeness = $totalCount > 0 ? (int) round(($filledCount / $totalCount) * 100) : 0;
?>
<div class="modal-body cc-brand-sheet cc-brand-dossier">
    <section class="cc-brand-dossier-hero">
        <div class="cc-brand-dossier-hero-main">
            <div class="cc-brand-avatar cc-brand-avatar-xl">
                <?php if ($logo !== '') { ?>
                    <img src="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                <?php } else { ?>
                    <span><?php echo htmlspecialchars($initial, ENT_QUOTES, 'UTF-8'); ?></span>
                <?php } ?>
            </div>
            <div class="cc-brand-dossier-copy">
                <div class="cc-brand-dossier-title-row">
                    <h3 class="cc-brand-dossier-name"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <span class="<?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cc-brand-dossier-id-row">
                    <?php if ($publicCode !== '') { ?>
                        <code class="cc-brand-id-chip"><?php echo htmlspecialchars($publicCode, ENT_QUOTES, 'UTF-8'); ?></code>
                    <?php } ?>
                    <?php if ($brandId !== '') { ?>
                        <span class="cc-brand-dossier-soft-id">Record #<?php echo htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php } ?>
                    <span class="cc-brand-dossier-fill"><?php echo (int) $filledCount; ?>/<?php echo (int) $totalCount; ?> fields · <?php echo (int) $completeness; ?>%</span>
                </div>
                <?php if ($metaChips) { ?>
                    <div class="cc-brand-dossier-chips">
                        <?php foreach ($metaChips as $chip) { ?>
                            <span class="cc-brand-dossier-chip"><?php echo htmlspecialchars($chip, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php } ?>
                    </div>
                <?php } ?>
                <?php if ($show('brand_description') !== '') { ?>
                    <p class="cc-brand-dossier-lead"><?php echo htmlspecialchars($show('brand_description'), ENT_QUOTES, 'UTF-8'); ?></p>
                <?php } ?>
            </div>
        </div>
        <div class="cc-brand-dossier-owner <?php echo $ownerLine === '' ? 'is-empty' : ''; ?>">
            <span class="cc-brand-dossier-owner-label">Owner</span>
            <strong><?php echo htmlspecialchars($ownerName !== '' ? $ownerName : 'Not assigned', ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php if ($ownerEmail !== '' && strcasecmp($ownerName, $ownerEmail) !== 0) { ?>
                <span><?php echo htmlspecialchars($ownerEmail, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php } ?>
            <?php if ($ownerId > 0) { ?>
                <span class="cc-brand-dossier-owner-id">#<?php echo (int) $ownerId; ?></span>
            <?php } ?>
        </div>
    </section>

    <div class="cc-brand-dossier-metrics">
        <div class="cc-brand-dossier-metric">
            <strong><?php echo (int) ($brand['branch_count'] ?? 0); ?></strong>
            <span>Branches</span>
        </div>
        <div class="cc-brand-dossier-metric">
            <strong><?php echo (int) ($brand['app_count'] ?? 0); ?></strong>
            <span>Apps</span>
        </div>
        <div class="cc-brand-dossier-metric">
            <strong><?php echo (int) ($brand['user_count'] ?? 0); ?></strong>
            <span>Users</span>
        </div>
        <div class="cc-brand-dossier-metric is-accent">
            <strong><?php echo (int) $completeness; ?>%</strong>
            <span>Profile filled</span>
        </div>
    </div>

    <div class="cc-brand-sheet-tabs cc-brand-dossier-tabs" role="tablist">
        <?php $first = true; foreach ($sections as $key => $section) { ?>
            <button type="button" class="cc-brand-sheet-tab <?php echo $first ? 'is-active' : ''; ?>" data-sheet="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($section['label'], ENT_QUOTES, 'UTF-8'); ?>
            </button>
        <?php $first = false; } ?>
    </div>

    <?php $first = true; foreach ($sections as $key => $section) { ?>
        <section class="cc-brand-dossier-panel <?php echo $first ? 'is-active' : ''; ?>" data-sheet-panel="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>">
            <header class="cc-brand-dossier-panel-head">
                <strong><?php echo htmlspecialchars($section['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <span><?php echo htmlspecialchars($section['blurb'], ENT_QUOTES, 'UTF-8'); ?></span>
            </header>
            <div class="cc-brand-dossier-grid">
                <?php foreach ($section['fields'] as $row) {
                    $value = (string) ($row['value'] ?? '');
                    $empty = ($value === '');
                    $wide = !empty($row['wide']);
                    $type = (string) ($row['type'] ?? 'text');
                    $href = (string) ($row['href'] ?? '');
                    $mono = !empty($row['mono']);
                    ?>
                    <article class="cc-brand-dossier-fact <?php echo $wide ? 'is-wide' : ''; ?> <?php echo $empty ? 'is-empty' : ''; ?>">
                        <span class="cc-brand-dossier-fact-label"><?php echo htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <div class="cc-brand-dossier-fact-value <?php echo $mono ? 'is-mono' : ''; ?>">
                            <?php if ($empty) { ?>
                                <em>Not set</em>
                            <?php } elseif ($type === 'email' || $type === 'link' || $type === 'doc') { ?>
                                <a href="<?php echo htmlspecialchars($href !== '' ? $href : '#', ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($type === 'email') ? '' : 'target="_blank" rel="noopener"'; ?>>
                                    <?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            <?php } elseif (($row['label'] ?? '') === 'Full address' || ($row['label'] ?? '') === 'Description' || ($row['label'] ?? '') === 'Notes') { ?>
                                <span class="cc-brand-dossier-multiline"><?php echo nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8')); ?></span>
                            <?php } else { ?>
                                <?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            </div>
        </section>
    <?php $first = false; } ?>
</div>
<div class="modal-footer cc-brand-sheet-actions">
    <?php if ($ccCanManage) {
        echo modal_anchor(
            get_uri('control-center/modal-form-brand'),
            'Edit',
            array('class' => 'cc-btn cc-btn-primary', 'title' => 'Edit Brand', 'data-post-id' => $brandId, 'data-modal-lg' => '1')
        );
    } ?>
    <a class="cc-btn" href="<?php echo get_uri('control-center/brand/' . rawurlencode($brandId) . '?tab=branches'); ?>">Branches</a>
    <?php if ($ccIsAdmin) { ?>
        <a class="cc-btn" href="<?php echo get_uri('control-center/subscriptions?brand_id=' . rawurlencode($brandId)); ?>">Plans</a>
        <?php echo modal_anchor(
            get_uri('control-center/modal-form-owner-transfer'),
            'Transfer',
            array('class' => 'cc-btn cc-btn-ghost', 'title' => 'Transfer ownership', 'data-post-brand_id' => $brandId, 'data-modal-lg' => '1')
        ); ?>
    <?php } ?>
    <?php if ($ccCanManage) { ?>
        <button type="button"
            class="cc-btn cc-btn-ghost cc-link-danger"
            data-cc-delete="brand"
            data-brand-id="<?php echo htmlspecialchars($publicCode !== '' ? $publicCode : $brandId, ENT_QUOTES, 'UTF-8'); ?>"
            data-title="Delete brand"
            data-cc-next="<?php echo htmlspecialchars(get_uri('control-center/brands'), ENT_QUOTES, 'UTF-8'); ?>"
            data-confirm="<?php echo htmlspecialchars('Delete ' . $name . '? Its branches, access, and subscriptions will be removed.', ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
    <?php } ?>
    <button type="button" class="cc-btn cc-btn-ghost" data-bs-dismiss="modal">Close</button>
</div>
<script>
(function ($) {
    if (!$) { return; }
    var $dialog = $('#ajaxModal .modal-dialog');
    $dialog.removeClass('modal-sm modal-lg custom-modal-lg cc-modal-wide cc-modal-brand cc-modal-branch cc-modal-grant cc-modal-access cc-modal-sub')
        .addClass('cc-modal-brand-detail');
    $('#ajaxModal').css('z-index', 20050);
    $('.modal-backdrop').css('z-index', 20040);

    $(document).off('click.ccBrandSheet').on('click.ccBrandSheet', '.cc-brand-sheet-tab', function () {
        var key = $(this).attr('data-sheet');
        var $sheet = $(this).closest('.cc-brand-sheet');
        $sheet.find('.cc-brand-sheet-tab').removeClass('is-active');
        $(this).addClass('is-active');
        $sheet.find('[data-sheet-panel]').removeClass('is-active');
        $sheet.find('[data-sheet-panel="' + key + '"]').addClass('is-active');
    });
})(window.jQuery);
</script>
