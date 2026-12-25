<?php
$studio = isset($emailTemplateStudio) && is_array($emailTemplateStudio) ? $emailTemplateStudio : array();
$template = isset($studio['template']) && is_array($studio['template']) ? $studio['template'] : array();
$assets = isset($studio['assets']) && is_array($studio['assets']) ? $studio['assets'] : array();
$imageLibrary = isset($studio['imageLibrary']) && is_array($studio['imageLibrary']) ? $studio['imageLibrary'] : array();
$catalog = isset($studio['catalog']) && is_array($studio['catalog']) ? $studio['catalog'] : array();
$mailboxes = isset($studio['mailboxes']) && is_array($studio['mailboxes']) ? $studio['mailboxes'] : array();
$canManage = !empty($studio['can_manage']);
$csEdJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csEdJson !== '') {
    $csEdAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csEdPerms = isset($csEdAuth['permissions']) && is_array($csEdAuth['permissions']) ? $csEdAuth['permissions'] : array();
    $canManage = !empty($csEdAuth['compatibility_mode']) || !empty($csEdPerms['__all__']) || !empty($csEdPerms['email.manage']);
}
$brand = isset($studio['brand']) && is_array($studio['brand']) ? $studio['brand'] : array();
$success = isset($customer_support_success) ? $customer_support_success : '';
$error = isset($customer_support_error) ? $customer_support_error : '';
$id = isset($template['id']) ? (int) $template['id'] : 0;
$eventKey = isset($template['event_key']) ? (string) $template['event_key'] : 'ticket.created';
$event = null;
foreach ($catalog as $row) {
    if ($row['key'] === $eventKey) {
        $event = $row;
    }
}
$layout = array('show_header' => 1, 'show_footer' => 1);
if (!empty($template['layout_json'])) {
    $decoded = json_decode((string) $template['layout_json'], true);
    if (is_array($decoded)) {
        $layout = array_merge($layout, $decoded);
    }
}
$logoWidth = isset($layout['logo_width']) ? (int) $layout['logo_width'] : 28;
$logoHeight = isset($layout['logo_height']) ? (int) $layout['logo_height'] : 28;
$outerBg = (isset($layout['outer_background_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $layout['outer_background_color'])) ? (string) $layout['outer_background_color'] : '#f4f6fb';
$emailBg = (isset($layout['email_background_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $layout['email_background_color'])) ? (string) $layout['email_background_color'] : '#ffffff';
$headerImageId = isset($layout['header_image_asset_id']) ? (int) $layout['header_image_asset_id'] : 0;
$footerImageId = isset($layout['footer_image_asset_id']) ? (int) $layout['footer_image_asset_id'] : 0;
if ($logoWidth < 20 || $logoWidth > 600) {
    $logoWidth = 28;
}
if ($logoHeight < 20 || $logoHeight > 300) {
    $logoHeight = 28;
}
$logoNaturalW = 0;
$logoNaturalH = 0;
$logoAssetId = !empty($template['logo_asset_id']) ? (int) $template['logo_asset_id'] : 0;
foreach ($assets as $assetRow) {
    if ((int) $assetRow['id'] === $logoAssetId) {
        $logoNaturalW = isset($assetRow['width']) ? (int) $assetRow['width'] : 0;
        $logoNaturalH = isset($assetRow['height']) ? (int) $assetRow['height'] : 0;
    }
}
$active = isset($template['status']) && $template['status'] === 'published';
$accent = !empty($template['accent_color']) ? $template['accent_color'] : '#ea580c';
$buttonColor = !empty($template['button_color']) ? $template['button_color'] : '#ea580c';
$headerTitle = isset($template['header_title']) && $template['header_title'] !== '' ? $template['header_title'] : 'Customer Support';
$footerText = isset($template['footer_text']) ? (string) $template['footer_text'] : "Thank you,\n{{brand_name}} Support Team";
$brandName = isset($brand['name']) ? (string) $brand['name'] : 'Support';
$companyName = '';
if ($id > 0 && isset($template['display_name_mode']) && $template['display_name_mode'] === 'custom') {
    $companyName = isset($template['custom_display_name']) ? (string) $template['custom_display_name'] : '';
} elseif ($id > 0) {
    $companyName = $brandName;
}
$brandLogo = isset($brand['logo_url']) ? (string) $brand['logo_url'] : '';
$customLogo = (!empty($template['logo_mode']) && $template['logo_mode'] === 'custom' && !empty($template['logo_asset_id']))
    ? site_url('customer-support/email/templates/assets/' . (int) $template['logo_asset_id'])
    : '';
$defaultBody = '<p>Hi {{customer_name}},</p>'
    . '<p>We\'ve received your support request (Ticket #{{ticket_number}}).<br>Our team is reviewing it and will get back to you as soon as possible.</p>'
    . '<table role="presentation" width="100%" style="background:#fff7ed;border:1px solid #ffedd5;border-radius:8px;margin:14px 0"><tr><td style="padding:12px 14px"><strong style="color:#c2410c">What happens next?</strong><p style="margin:6px 0 0">You will receive another email once your request is assigned to our support team.</p></td></tr></table>'
    . '<p style="text-align:center"><a data-cs-button="ticket" href="{{ticket_link}}" style="display:inline-block;padding:10px 18px;background:#ea580c;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:700">View Your Ticket</a></p>'
    . '<p>If you have any additional information, simply reply to this email.</p>';
$body = isset($template['body_html']) && trim((string) $template['body_html']) !== '' ? (string) $template['body_html'] : $defaultBody;
$fields = \App\Services\CustomerSupport\EmailTemplateCatalog::fieldsForAudience('customer');
$internalFields = \App\Services\CustomerSupport\EmailTemplateCatalog::fieldsForAudience('internal');
$internalKeys = array();
foreach ($internalFields as $group) {
    foreach ($group as $key => $label) {
        $internalKeys[$key] = true;
    }
}
$assetIds = array();
foreach ($assets as $asset) {
    $assetIds[] = (int) $asset['id'];
}
$icon = function ($path) {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">' . $path . '</svg>';
};
?>
<style>
.cs-ed{color:var(--cs-text)}
.cs-ed-back{color:var(--cs-text-muted);text-decoration:none;font-size:13px;font-weight:650}
.cs-ed-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin:8px 0 14px}
.cs-ed h1{margin:0;font-size:22px;font-weight:750;letter-spacing:-.02em}
.cs-ed-sub{margin:4px 0 0;color:var(--cs-text-muted);font-size:13px}
.cs-ed-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.cs-ed-btn{height:38px;border-radius:8px;padding:0 12px;font:650 13px inherit;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;border:1px solid var(--cs-border);background:var(--cs-surface);color:var(--cs-text)}
.cs-ed-btn svg{width:15px;height:15px}
.cs-ed-btn.primary{background:var(--cs-brand);border-color:var(--cs-brand);color:#fff}
.cs-ed-btn.active{border-color:var(--cs-brand);color:var(--cs-brand)}
.cs-ed-switch{display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:650}
.cs-ed-switch i{width:36px;height:20px;border-radius:99px;background:#e2e8f0;position:relative;display:inline-block}
.cs-ed-switch i:after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:99px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.15)}
.cs-ed-switch.on i{background:var(--cs-brand)}
.cs-ed-switch.on i:after{left:18px}
.cs-ed-meta{display:grid;grid-template-columns:minmax(180px,1fr) minmax(180px,1fr) minmax(280px,1.6fr);gap:12px;margin-bottom:12px}
.cs-ed-meta label,.cs-ed-card label{display:block;margin:0 0 4px;font-size:12px;font-weight:650;color:var(--cs-text-muted)}
.cs-ed input[type=text],.cs-ed input[type=number],.cs-ed input[type=search],.cs-ed input[type=email],.cs-ed select,.cs-ed textarea{width:100%;box-sizing:border-box;height:38px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);padding:0 10px;font:inherit}
.cs-ed-logo-dim{margin:8px 0}
.cs-ed-logo-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.cs-ed-unit{display:flex;align-items:center;gap:4px;min-width:0}
.cs-ed-unit span{color:var(--cs-text-muted);font-size:12px;font-weight:650}
.cs-ed textarea{height:72px;padding:8px 10px;resize:vertical}
.cs-ed-grid{display:grid;grid-template-columns:340px minmax(0,1fr) 280px;gap:16px;align-items:stretch}
.cs-ed-grid.cs-cards{grid-template-columns:360px minmax(0,1fr)}
.cs-ed-grid.cs-cards .cs-ed-fields{display:none}
.cs-ed-card{background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:8px;box-shadow:var(--cs-shadow-sm);padding:12px;min-width:0;min-height:0;max-height:calc(100vh - 210px);overflow:auto}
.cs-block-head{display:flex;justify-content:space-between;gap:8px;align-items:center;margin:0 0 8px}
.cs-block{border:0;border-radius:8px;padding:0;margin:0 0 8px;background:transparent;box-sizing:border-box}
.cs-block.selected{outline:2px solid #ea580c;outline-offset:-2px}
.cs-block-face{overflow:hidden;min-width:0}
.cs-block-top{display:flex;gap:6px;align-items:center;min-width:0}
.cs-block-top strong{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cs-block-top button{height:28px;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);cursor:pointer}
.cs-block-handle{cursor:grab}
.cs-block-handle:active{cursor:grabbing}
.cs-ed textarea,.cs-ed input[type=text],.cs-ed input[type=number],.cs-ed input[type=search],.cs-ed input[type=email],.cs-ed-canvas,.cs-pair-copy{cursor:text}
.cs-card-sec{margin:8px 0;border-top:1px solid var(--cs-border);padding-top:8px}
.cs-card-sec summary{cursor:pointer;font-size:12px;font-weight:750}
.cs-type-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.cs-type-tile{text-align:left;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);padding:8px;cursor:pointer;color:var(--cs-text)}
.cs-type-tile strong{display:block;font-size:13px}
.cs-type-tile span{display:block;color:var(--cs-text-muted);font-size:12px;margin-top:4px}
.cs-type-demo{height:42px;border:1px dashed var(--cs-border);border-radius:6px;margin-bottom:6px;background:var(--cs-surface-2)}
.cs-type-demo.img{background:linear-gradient(135deg,#ffedd5,#fff)}
.cs-type-demo.split{background:linear-gradient(90deg,#ffedd5 42%,#fff 42%)}
.cs-type-demo.note{background:#fff7ed;border-style:solid}
.cs-lib-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(88px,1fr));gap:8px}
.cs-lib-grid button{border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);padding:4px;cursor:pointer}
.cs-lib-grid img{width:100%;height:64px;object-fit:contain}
.cs-card-photo{display:block;max-width:100%}
.cs-card-empty{padding:14px;border:1px dashed var(--cs-border);border-radius:8px;text-align:center;color:var(--cs-text-muted);font-size:13px}
.cs-card-empty-panel{border:1px dashed var(--cs-border);border-radius:8px;padding:14px;background:var(--cs-surface-2)}
.cs-card-empty-panel strong{display:block;font-size:14px;margin-bottom:4px}
.cs-card-empty-panel p{margin:0 0 12px;color:var(--cs-text-muted);font-size:13px;line-height:1.45}
.cs-pair{display:flex;align-items:stretch;min-width:0}
.cs-pair.gap-none{gap:0px}.cs-pair.gap-small{gap:8px}.cs-pair.gap-medium{gap:16px}.cs-pair.gap-large{gap:24px}
.cs-pair.stack{flex-direction:column}
.cs-pair.reverse{flex-direction:row-reverse}
.cs-pair.stack.reverse{flex-direction:column-reverse}
.cs-pair-media,.cs-pair-copy{min-width:0}
.cs-pair-media img,.cs-pair-media .cs-card-photo{max-width:100%;display:block}
.cs-pair-copy{flex:1;min-height:120px;border:1px dashed var(--cs-border);border-radius:8px;padding:8px 10px;outline:none;background:#fff;color:#111827}
html[data-cs-theme="dark"] .cs-pair-copy{background:#0f172a;color:#e2e8f0}
.cs-pair-copy:focus{border-color:#ea580c}
.cs-call-body{display:flex;gap:8px;align-items:flex-start;min-width:0}
.cs-call-icon{flex:0 0 auto;width:28px;font-size:18px;line-height:1.4}
.cs-call-main{flex:1;min-width:0}
.cs-call-heading,.cs-call-text{cursor:text;outline:none;min-height:1.4em;white-space:pre-wrap;word-break:break-word}
.cs-call-heading{font-weight:750;margin:0 0 6px}
.cs-call-heading.cs-call-hint:before{content:"Click here to add heading or description.";color:#94a3b8;font-weight:500}
@media(max-width:800px){.cs-pair,.cs-pair.reverse{flex-direction:column}.cs-pair-media{flex:1 1 auto !important;width:100% !important}}
.cs-mail-outer{padding:12px;border-radius:8px}
.cs-swatches button.on{box-shadow:inset 0 0 0 2px #ea580c}
@media(max-width:1100px){.cs-ed-grid.cs-cards{grid-template-columns:1fr}.cs-ed-grid.cs-cards .cs-ed-fields{display:block}.cs-ed-card{max-height:none}}
.cs-ed-tabs{display:flex;justify-content:space-between;align-items:flex-end;gap:2px;border-bottom:1px solid var(--cs-border);margin:-4px 0 12px;min-width:0}
.cs-ed-tabs button{flex:0 0 auto;height:34px;border:0;background:transparent;color:var(--cs-text-muted);font:650 12px inherit;cursor:pointer;border-bottom:2px solid transparent;padding:0;white-space:nowrap}
.cs-ed-tabs button.active{color:var(--cs-brand);border-bottom-color:var(--cs-brand)}
@media(max-width:420px){.cs-ed-tabs{flex-wrap:wrap;justify-content:flex-start;column-gap:10px;row-gap:0}}
.cs-ed-card h2{margin:0 0 4px;font-size:14px}
.cs-ed-note{margin:0 0 10px;color:var(--cs-text-muted);font-size:12px;line-height:1.45}
.cs-ed-row{display:flex;justify-content:space-between;gap:10px;align-items:center;padding:8px 0;border-bottom:1px solid var(--cs-border)}
.cs-ed-choice{display:flex;gap:8px;align-items:center;padding:8px;border:1px solid var(--cs-border);border-radius:8px;margin:0 0 8px}
.cs-ed-choice img,.cs-ed-logo{width:36px;height:36px;object-fit:contain;border-radius:6px;background:var(--cs-surface-2)}
.cs-ed-colors{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.cs-ed-colors input[type=color]{width:100%;height:38px;padding:4px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface)}
.cs-ed-toolbar{display:flex;flex-wrap:wrap;gap:4px;padding-bottom:8px;border-bottom:1px solid var(--cs-border);margin-bottom:8px}
.cs-ed-toolbar button,.cs-ed-toolbar select{height:32px;min-width:32px;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;padding:0 6px}
.cs-ed-toolbar svg{width:15px;height:15px}
.cs-ed-mail{background:#fff;color:#111827;border:1px solid #e6eaf2;border-radius:8px;overflow:hidden}
html[data-cs-theme="dark"] .cs-ed-mail{background:#0f172a;color:#e2e8f0}
.cs-ed-mail-head{display:flex;justify-content:space-between;align-items:center;padding:14px 16px 10px;font-weight:750}
.cs-ed-mail-head span{font-weight:500;color:#64748b;font-size:13px}
.cs-ed-rule{height:3px;margin:0 16px 8px;background:#ea580c}
.cs-ed-canvas{min-height:420px;padding:12px 20px 16px;outline:none}
.cs-ed-foot{padding:4px 16px 14px;color:#64748b;font-size:13px;white-space:pre-wrap}
.cs-ed-field{width:100%;text-align:left;border:0;border-bottom:1px solid var(--cs-border);background:transparent;color:var(--cs-text);padding:8px 0;cursor:pointer;font:inherit}
.cs-ed-field small{display:block;color:var(--cs-text-muted);font-size:11px}
.cs-ed-group{margin-top:8px}
.cs-ed-group > button{width:100%;display:flex;justify-content:space-between;border:0;background:transparent;color:var(--cs-text);font:750 12px inherit;cursor:pointer;padding:6px 0}
.cs-ed-frame{width:100%;min-width:640px;height:min(72vh,760px);min-height:420px;border:1px solid var(--cs-border);border-radius:8px;background:#f4f6fb}
.cs-ed-frame.mobile{width:min(390px,100%);min-width:0;margin:0 auto;display:block}
.cs-ed-preview-bar{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}
.cs-ed-alert{padding:10px 12px;border-radius:8px;margin-bottom:10px;font-size:13px}
.cs-ed-alert.ok{background:#dcfce7;color:#166534}.cs-ed-alert.bad{background:#ffe4e6;color:#9f1239}
.cs-ed-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);display:none;z-index:60;place-items:center}
.cs-ed-modal.open{display:grid}
.cs-ed-modal .panel{width:min(640px,94vw);max-height:92vh;overflow:auto}
.cs-ed-modal.wide .panel{width:min(1040px,96vw)}
.cs-img-switch{display:flex;gap:4px;margin:8px 0}
.cs-img-switch button{flex:1;height:30px;border:1px solid var(--cs-border);background:var(--cs-surface);color:var(--cs-text);border-radius:6px;cursor:pointer;font:650 12px inherit}
.cs-img-switch button.on{border-color:#ea580c;color:#ea580c}
.cs-img-tools{display:flex;gap:6px;margin:0 0 8px}
.cs-img-tools input,.cs-img-tools select{min-width:0;flex:1}
.cs-ed-thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(108px,1fr));gap:8px;max-height:420px;overflow:auto}
.cs-img-card{position:relative;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);padding:6px;min-width:0}
.cs-img-card.on{outline:2px solid #ea580c;outline-offset:-2px}
.cs-img-card img,.cs-img-missing{width:100%;height:64px;object-fit:contain;background:var(--cs-surface-2);border-radius:6px}
.cs-img-missing{display:flex;align-items:center;justify-content:center;text-align:center;font-size:11px;line-height:1.3;color:var(--cs-text-muted);padding:4px}
.cs-img-name,.cs-img-meta{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cs-img-name{font-size:11px;margin-top:4px}
.cs-img-meta{font-size:10px;color:var(--cs-text-muted)}
.cs-img-menu{position:absolute;top:8px;right:8px;width:22px;height:22px;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);cursor:pointer;padding:0}
.cs-img-pop{position:absolute;z-index:6;right:6px;top:32px;min-width:168px;background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:8px;box-shadow:var(--cs-shadow-sm);padding:4px}
.cs-img-pop button{display:block;width:100%;text-align:left;border:0;background:transparent;color:var(--cs-text);padding:6px 8px;cursor:pointer;font:500 12px inherit}
.cs-ed-file{display:flex;justify-content:space-between;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid var(--cs-border);font-size:12px}
@media(max-width:1100px){.cs-ed-meta{grid-template-columns:1fr}}
@media(max-width:800px){.cs-ed-head{display:flex;flex-direction:column}}
</style>
<div class="cs-ed">
    <?php $csEmailNav = 'templates'; include __DIR__ . '/../partials/email-subnav.php'; ?>
    <?php if ($success): ?><div class="cs-ed-alert ok"><?= esc($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="cs-ed-alert bad"><?= esc($error) ?></div><?php endif; ?>
    <a class="cs-ed-back" id="csEdBack" href="<?= esc(site_url('customer-support/email/templates'), 'attr') ?>">← Back to Templates</a>
    <form id="csEdForm" method="post" action="<?= esc(site_url('customer-support/email/templates/save'), 'attr') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="csEdRecordId" value="<?= $csEdJson !== '' ? '' : $id ?>">
        <input type="hidden" name="body_html" id="csEdBody">
        <input type="hidden" name="status" id="csStatus" value="<?= $active ? 'published' : 'draft' ?>">
        <input type="hidden" name="asset_ids" id="csAssetIds" value="<?= esc(implode(',', $assetIds), 'attr') ?>">
        <input type="hidden" name="content_blocks" id="csBlocksJson" value="">
        <input type="hidden" name="show_header" value="0">
        <input type="hidden" name="show_footer" value="0">
        <div class="cs-ed-head">
            <div>
                <h1><?= $id > 0 ? 'Edit Email Template' : 'New Email Template' ?></h1>
                <p class="cs-ed-sub">Create and customize your email template with branding, rich content and dynamic fields.</p>
            </div>
            <div class="cs-ed-actions">
                <button class="cs-ed-switch <?= $active ? 'on' : '' ?>" id="csActive" type="button" <?= $canManage ? '' : 'disabled' ?>><i></i> Active</button>
                <button class="cs-ed-btn" type="button" id="csPreviewOpen"><?= $icon('<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>') ?> Preview</button>
                <button class="cs-ed-btn" type="button" id="csTestOpen" <?= $canManage ? '' : 'disabled' ?>><?= $icon('<path d="m22 2-7 20-4-9-9-4 20-7z"/>') ?> Send Test Email</button>
                <?php if ($canManage): ?><button class="cs-ed-btn primary" type="submit" id="csSave" <?= $csEdJson !== '' ? 'disabled' : '' ?>><?= $icon('<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>') ?> Save Template</button><?php endif; ?>
            </div>
        </div>
        <div class="cs-ed-meta">
            <div><label>Template Name *</label><input type="text" name="name" id="csEdName" required maxlength="160" value="<?= esc(isset($template['name']) ? $template['name'] : '', 'attr') ?>" <?= $canManage ? '' : 'readonly' ?>></div>
            <div>
                <label>Event Type *</label>
                <select name="event_key" id="csEdEvent" <?= $canManage ? '' : 'disabled' ?>>
                    <?php foreach ($catalog as $row): ?>
                        <option value="<?= esc($row['key'], 'attr') ?>" data-audience="<?= esc($row['audience'], 'attr') ?>" data-connected="<?= !empty($row['connected']) ? '1' : '0' ?>" data-note="<?= esc($row['note'], 'attr') ?>" <?= $eventKey === $row['key'] ? 'selected' : '' ?>><?= esc($row['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label>Subject *</label><input type="text" name="subject" id="csEdSubject" required maxlength="255" value="<?= esc(isset($template['subject']) ? $template['subject'] : 'We\'ve received your support request #{{ticket_number}}', 'attr') ?>" <?= $canManage ? '' : 'readonly' ?>></div>
        </div>
        <div class="cs-ed-grid">
            <aside class="cs-ed-card">
                <div class="cs-ed-tabs">
                    <button type="button" data-pane="content">Content</button>
                    <button type="button" class="active" data-pane="brand">Branding</button>
                    <button type="button" data-pane="images">Images</button>
                    <button type="button" data-pane="docs">Documents</button>
                    <button type="button" data-pane="settings">Settings</button>
                </div>
                <div data-pane-body="content">
                    <details class="cs-card-sec" open>
                        <summary>Email Background &amp; Colors</summary>
                        <label>Outer Email Background</label>
                        <p class="cs-ed-note">Controls the background surrounding the email content container.</p>
                        <div class="cs-swatches" data-email-swatch="outer">
                            <button type="button" data-color="#ffffff" style="background:#ffffff" title="White"></button>
                            <button type="button" data-color="#fff4e8" style="background:#fff4e8" title="Cream"></button>
                            <button type="button" data-color="#e6f0ff" style="background:#e6f0ff" title="Light Blue"></button>
                            <button type="button" data-color="#eaf7ef" style="background:#eaf7ef" title="Light Mint"></button>
                            <button type="button" data-color="#282c38" style="background:#282c38" title="Charcoal"></button>
                        </div>
                        <input type="color" id="csOuterBg" value="<?= esc($outerBg, 'attr') ?>" aria-label="Outer email background picker">
                        <input type="hidden" name="outer_background_color" id="csOuterBgValue" value="<?= esc($outerBg, 'attr') ?>">
                        <input type="text" id="csOuterBgHex" value="<?= esc($outerBg, 'attr') ?>" maxlength="7" spellcheck="false" aria-label="Outer email background hex">
                        <button class="cs-ed-btn" type="button" id="csOuterBgReset">Reset to Default</button>
                        <label>Entire Email Background</label>
                        <p class="cs-ed-note">Controls the main background of your email, including its header, body and footer.</p>
                        <div class="cs-swatches" data-email-swatch="email">
                            <button type="button" data-color="#ffffff" style="background:#ffffff" title="White"></button>
                            <button type="button" data-color="#fff4e8" style="background:#fff4e8" title="Cream"></button>
                            <button type="button" data-color="#e6f0ff" style="background:#e6f0ff" title="Light Blue"></button>
                            <button type="button" data-color="#eaf7ef" style="background:#eaf7ef" title="Light Mint"></button>
                            <button type="button" data-color="#282c38" style="background:#282c38" title="Charcoal"></button>
                        </div>
                        <input type="color" id="csEmailBg" value="<?= esc($emailBg, 'attr') ?>" aria-label="Entire email background picker">
                        <input type="hidden" name="email_background_color" id="csEmailBgValue" value="<?= esc($emailBg, 'attr') ?>">
                        <input type="text" id="csEmailBgHex" value="<?= esc($emailBg, 'attr') ?>" maxlength="7" spellcheck="false" aria-label="Entire email background hex">
                        <button class="cs-ed-btn" type="button" id="csEmailBgReset">Reset to Default</button>
                        <p class="cs-ed-note" id="csEmailBgWarn" hidden>This background is dark. Body text stays dark, so check that it remains readable.</p>
                    </details>
                    <h2>Card Builder</h2>
                    <p class="cs-ed-note">Create and customize content cards for your email.</p>
                    <button class="cs-ed-btn primary" type="button" id="csAddBlock" style="margin-bottom:10px">+ Add Content Block</button>
                    <?php $hasCards = !empty($layout['content_blocks']) && is_array($layout['content_blocks']); ?>
                    <div id="csCardEmpty" <?= $hasCards ? 'hidden' : '' ?>>
                        <div class="cs-card-empty-panel">
                            <strong>No content cards yet</strong>
                            <p>Use Add Content Block above to create your first card.</p>
                        </div>
                    </div>
                    <div id="csCardTools" <?= $hasCards ? '' : 'hidden' ?>>
                    <label>Select Card</label><select id="csCardSelect" disabled><option value="">No cards added yet</option></select>
                    <label>Card Style</label>
                    <select id="csCardStyle"><option value="minimal">Minimal Highlight</option><option value="soft">Soft Border</option><option value="elevated">Elevated Card</option><option value="editorial">Editorial Card</option></select>
                    <label>Apply Settings To</label>
                    <select id="csApplyScope"><option value="card">This Card Only</option><option value="all">All Cards in This Email</option><option value="defaults">Default for New Cards</option></select>
                    <button class="cs-ed-btn" type="button" id="csApplyAll" hidden>Apply appearance to all cards</button>
                    <button class="cs-ed-btn" type="button" id="csSaveDefault" hidden>Save as default for new cards</button>
                    <details class="cs-card-sec" open data-for="image_only image_text">
                        <summary>Image Settings</summary>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin:8px 0">
                            <button class="cs-ed-btn" type="button" id="csCardPick">Select Existing Image</button>
                            <button class="cs-ed-btn" type="button" id="csCardUpload">Upload New Image</button>
                            <button class="cs-ed-btn" type="button" id="csCardRemove">Remove Image</button>
                        </div>
                        <p class="cs-ed-note" id="csCardUploadNote">Upload or select an image only after an Image card is selected. Percentage width cannot exceed 100%.</p>
                        <label>Image Width</label>
                        <div class="cs-ed-logo-grid"><input type="number" id="csCardWidth" min="10" max="100" value="100"><select id="csCardWidthUnit"><option value="%">%</option><option value="px">px</option></select></div>
                        <label>Image Height</label>
                        <div class="cs-ed-logo-grid"><select id="csCardHeightMode"><option value="auto">Auto</option><option value="px">Pixels</option></select><input type="number" id="csCardHeight" min="20" max="400" value="240"></div>
                        <label>Fit Mode</label><select id="csCardFit"><option value="contain">Contain</option><option value="cover">Cover</option><option value="stretch">Stretch</option><option value="original">Original</option></select>
                        <label>Alignment</label><select id="csCardAlign"><option value="left">Left</option><option value="center">Center</option><option value="right">Right</option></select>
                        <label>Border Radius <span id="csCardRadiusLabel">12 px</span></label><input type="range" id="csCardRadius" min="0" max="24" value="12">
                        <label>Alt text</label><input type="text" id="csCardAlt" maxlength="180">
                        <label>Optional link</label><input type="text" id="csCardLink" placeholder="https:// or {{ticket_link}}">
                        <p class="cs-ed-note" id="csImageLinkWarn" hidden>Use https:// or {{ticket_link}}, {{customer_portal_link}}, or {{company_website}}.</p>
                        <label><input type="checkbox" id="csCardCaptionOn"> Optional caption</label>
                        <input type="text" id="csCardCaption" maxlength="240" placeholder="Caption">
                    </details>
                    <details class="cs-card-sec" open>
                        <summary>Card Appearance</summary>
                        <label>Background</label>
                        <div class="cs-swatches" id="csSwatches">
                            <button type="button" data-color="#ffffff" style="background:#fff" title="White"></button>
                            <button type="button" data-color="#fff7ed" style="background:#fff7ed" title="Cream"></button>
                            <button type="button" data-color="#eff6ff" style="background:#eff6ff" title="Light Blue"></button>
                            <button type="button" data-color="#ecfdf5" style="background:#ecfdf5" title="Light Mint"></button>
                            <button type="button" data-color="#1f2937" style="background:#1f2937" title="Dark Charcoal"></button>
                        </div>
                        <input type="color" id="csCardBg"><input type="text" id="csCardBgHex" value="#ffffff" maxlength="7">
                        <label>Border Color</label><input type="color" id="csCardBorder">
                        <label>Border Thickness</label><select id="csCardBorderWidth"><option value="0">None</option><option value="1">Thin</option><option value="2">Medium</option><option value="3">Thick</option></select>
                        <label>Padding</label><select id="csCardPad"><option value="0">None</option><option value="8">Small</option><option value="16">Medium</option><option value="24">Large</option></select>
                        <label>Space below card</label><input type="number" id="csCardGap" min="0" max="40" value="12">
                    </details>
                    <details class="cs-card-sec" data-for="image_text callout text button">
                        <summary>Content and Button</summary>
                        <div data-for="image_text"><label>Image &amp; Text Layout</label><select id="csCardLayout"><option value="image_left">Image Left / Text Right</option><option value="image_right">Text Left / Image Right</option><option value="image_top">Image Top / Text Bottom</option><option value="text_top">Text Top / Image Bottom</option></select><div id="csSplitRow"><label>Image / Text Split</label><select id="csCardSplit"><option value="30">30% Image / 70% Text</option><option value="40">40% Image / 60% Text</option><option value="50">50% Image / 50% Text</option><option value="60">60% Image / 40% Text</option><option value="70">70% Image / 30% Text</option></select></div><label>Gap Between Image and Text</label><select id="csCardColumnGap"><option value="none">None</option><option value="small">Small</option><option value="medium">Medium</option><option value="large">Large</option></select></div>
                        <div data-for="callout"><label>Icon</label><select id="csCardIcon"><option value="none">None</option><option value="info">Info</option><option value="clock">Clock</option></select></div>
                        <div data-for="image_text callout"><label>Heading</label><input type="text" id="csCardHeading" maxlength="180"><label>Description</label><textarea id="csCardText"></textarea></div>
                        <div data-for="image_text callout button"><label>Button label</label><input type="text" id="csCardButton" maxlength="80"><label>Button link</label><input type="text" id="csCardButtonUrl" placeholder="{{ticket_link}}"><p class="cs-ed-note" id="csButtonUrlWarn" hidden>Use https:// or {{ticket_link}}, {{customer_portal_link}}, or {{company_website}}.</p></div>
                        <p class="cs-ed-note">Leave a heading or description empty to hide it. Placeholders such as {{customer_name}} stay available.</p>
                    </details>
                    </div>
                    <div hidden>
                        <input type="text" id="csImgWidth" placeholder="e.g. 240">
                        <input type="text" id="csImgAlt">
                        <button type="button" data-align="left">Align left</button>
                        <button type="button" data-align="center">Center</button>
                        <button type="button" data-align="right">Align right</button>
                    </div>
                </div>
                <div data-pane-body="brand">
                    <h2>Branding &amp; Logo Settings</h2>
                    <p class="cs-ed-note">Configure how your company branding appears in this email template.</p>
                    <div class="cs-ed-row">
                        <div><strong style="font-size:13px">Use company branding automatically</strong><div class="cs-ed-note">Uses the current brand's logo, company name and support details.</div></div>
                        <button class="cs-ed-switch <?= !isset($template['use_company_branding']) || !empty($template['use_company_branding']) ? 'on' : '' ?>" id="csBrandAuto" type="button"><i></i></button>
                    </div>
                    <input type="hidden" name="use_company_branding" id="csBrandAutoVal" value="<?= !isset($template['use_company_branding']) || !empty($template['use_company_branding']) ? '1' : '0' ?>">
                    <label>Logo Source</label>
                    <label class="cs-ed-choice"><input type="radio" name="logo_mode" value="brand" <?= empty($template['logo_mode']) || $template['logo_mode'] !== 'custom' ? 'checked' : '' ?>> <span>Use current brand logo</span> <?php if ($brandLogo !== ''): ?><img src="<?= esc($brandLogo, 'attr') ?>" alt=""><?php else: ?><span class="cs-ed-logo"></span><?php endif; ?></label>
                    <label class="cs-ed-choice"><input type="radio" name="logo_mode" value="custom" <?= isset($template['logo_mode']) && $template['logo_mode'] === 'custom' ? 'checked' : '' ?>> <span>Upload custom logo for this template only</span> <img id="csCustomLogo" alt="" src="<?= esc($customLogo, 'attr') ?>" style="<?= $customLogo === '' ? 'display:none' : '' ?>"></label>
                    <input type="hidden" name="logo_asset_id" id="csLogoId" value="<?= !empty($template['logo_asset_id']) ? (int) $template['logo_asset_id'] : '' ?>">
                    <div style="display:flex;gap:6px">
                        <button class="cs-ed-btn" type="button" id="csUploadLogo">Upload Logo</button>
                        <button class="cs-ed-btn" type="button" id="csRemoveLogo">Remove custom logo</button>
                    </div>
                    <p class="cs-ed-note">PNG, JPG, WEBP, SVG, or AI. Maximum 2 MB. SVG and AI are stored securely and shown as PNG. Stored for this brand only.</p>
                    <div class="cs-ed-logo-dim">
                        <label>Logo Dimensions</label>
                        <div class="cs-ed-logo-grid">
                            <label>Width<span class="cs-ed-unit"><input type="number" name="logo_width" id="csLogoWidth" min="20" max="600" value="<?= (int) $logoWidth ?>"> <span>px</span></span></label>
                            <label>Height<span class="cs-ed-unit"><input type="number" name="logo_height" id="csLogoHeight" min="20" max="300" value="<?= (int) $logoHeight ?>"> <span>px</span></span></label>
                        </div>
                        <button class="cs-ed-btn" type="button" id="csLogoReset">Reset to Default</button>
                        <p class="cs-ed-note" id="csLogoWarn" hidden></p>
                    </div>
                    <label for="csCustomName">Company Name</label>
                    <input type="hidden" name="display_name_mode" value="custom">
                    <input type="text" name="custom_display_name" id="csCustomName" maxlength="160" value="<?= esc($companyName, 'attr') ?>" placeholder="Enter company name" autocomplete="organization">
                    <label>Header Title / Department</label>
                    <input type="text" name="header_title" id="csHeaderTitle" maxlength="160" value="<?= esc($headerTitle, 'attr') ?>">
                    <div class="cs-ed-colors">
                        <div><label>Primary Accent Color</label><input type="color" id="csAccent" value="<?= esc($accent, 'attr') ?>"><input type="text" name="accent_color" id="csAccentText" value="<?= esc($accent, 'attr') ?>"></div>
                        <div><label>Button Color</label><input type="color" id="csButton" value="<?= esc($buttonColor, 'attr') ?>"><input type="text" name="button_color" id="csButtonText" value="<?= esc($buttonColor, 'attr') ?>"></div>
                    </div>
                    <label>Footer Signature</label>
                    <textarea name="footer_text" id="csFooter"><?= esc($footerText) ?></textarea>
                    <p class="cs-ed-note">Supports dynamic fields. This appears in the email footer.</p>
                </div>
                <div data-pane-body="images" hidden>
                    <h2>Images</h2>
                    <button class="cs-ed-btn primary" type="button" id="csUploadImage">Upload Image</button>
                    <input type="hidden" name="header_image_asset_id" id="csHeaderImageId" value="<?= (int) $headerImageId ?>">
                    <input type="hidden" name="footer_image_asset_id" id="csFooterImageId" value="<?= (int) $footerImageId ?>">
                    <div class="cs-img-switch">
                        <button type="button" data-img-view="used" class="on">In This Email</button>
                        <button type="button" data-img-view="library">Image Library</button>
                    </div>
                    <div id="csImgUsed"></div>
                    <div id="csImgLibrary" hidden>
                        <div class="cs-img-tools">
                            <input type="search" id="csImgSearch" placeholder="Search images" aria-label="Search images">
                            <select id="csImgSort" aria-label="Sort images">
                                <option value="new">Newest</option>
                                <option value="name">Name</option>
                                <option value="used">Used first</option>
                            </select>
                        </div>
                        <div class="cs-ed-thumbs" id="csThumbs"></div>
                    </div>
                    <p class="cs-ed-note" id="csImgDetail">Select an image to see its filename and actions.</p>
                </div>
                <div data-pane-body="docs" hidden>
                    <h2>Documents</h2>
                    <p class="cs-ed-note">PDFs are attached only when this template is used by the connected acknowledgement sender.</p>
                    <button class="cs-ed-btn" type="button" id="csUploadPdf">Upload PDF</button>
                    <div id="csDocs">
                        <?php foreach ($assets as $asset): if ($asset['kind'] !== 'pdf') { continue; } ?>
                            <div class="cs-ed-file">
                                <label><input type="checkbox" name="pdf_include[]" value="<?= (int) $asset['id'] ?>" <?= !isset($asset['include_in_email']) || (int) $asset['include_in_email'] === 1 ? 'checked' : '' ?>> <?= esc($asset['original_name']) ?></label>
                                <span><?= (int) round(((int) $asset['byte_size']) / 1024) ?> KB</span>
                                <a href="<?= esc(site_url('customer-support/email/templates/assets/' . (int) $asset['id']), 'attr') ?>">View</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div data-pane-body="settings" hidden>
                    <h2>Template settings</h2>
                    <p class="cs-ed-note" id="csConn"><?= (!empty($event) && !empty($event['connected'])) ? 'This event is connected to acknowledgement sending when it is the published default.' : 'Template available — automatic sending not connected.' ?></p>
                    <label><input type="checkbox" name="show_header" value="1" <?= !empty($layout['show_header']) ? 'checked' : '' ?>> Show email header</label>
                    <label><input type="checkbox" name="show_footer" value="1" <?= !empty($layout['show_footer']) ? 'checked' : '' ?>> Show email footer</label>
                    <p class="cs-ed-note">Active means the template can be chosen. It is not the event default until you set it. Setting a default does not send email.</p>
                    <?php if ($canManage && $id > 0 && empty($template['is_default'])): ?>
                        <button class="cs-ed-btn" type="submit" form="csDefaultForm">Set as default</button>
                    <?php elseif (!empty($template['is_default'])): ?>
                        <p class="cs-ed-note">This template is the published default for its event.</p>
                    <?php endif; ?>
                </div>
            </aside>
            <section class="cs-ed-card">
                <div class="cs-ed-toolbar">
                    <select id="csEdBlock" aria-label="Style"><option value="P">Paragraph</option><option value="H1">Heading</option><option value="H2">Heading 2</option></select>
                    <button type="button" data-cmd="bold" title="Bold"><?= $icon('<path d="M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z"/>') ?></button>
                    <button type="button" data-cmd="italic" title="Italic"><?= $icon('<path d="M19 4h-9M14 20H5M15 4 9 20"/>') ?></button>
                    <button type="button" data-cmd="underline" title="Underline"><?= $icon('<path d="M6 4v6a6 6 0 0 0 12 0V4M4 20h16"/>') ?></button>
                    <button type="button" data-cmd="insertUnorderedList" title="Bullets"><?= $icon('<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>') ?></button>
                    <button type="button" data-cmd="insertOrderedList" title="Numbered"><?= $icon('<path d="M10 6h10M10 12h10M10 18h10M4 6h1v4M4 10h2M4 16h1l1 2h-2"/>') ?></button>
                    <button type="button" data-cmd="justifyLeft" title="Align left"><?= $icon('<path d="M4 6h16M4 12h10M4 18h14"/>') ?></button>
                    <button type="button" data-cmd="justifyCenter" title="Align center"><?= $icon('<path d="M4 6h16M7 12h10M5 18h14"/>') ?></button>
                    <button type="button" id="csEdLink" title="Link"><?= $icon('<path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7-7l-1.2 1.2"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7 7l1.2-1.2"/>') ?></button>
                    <button type="button" id="csEdImage" title="Image"><?= $icon('<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="m21 16-5-5-9 9"/>') ?></button>
                    <button type="button" id="csEdDoc" title="Document link"><?= $icon('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>') ?></button>
                    <button type="button" id="csEdButton" title="Button"><?= $icon('<rect x="3" y="8" width="18" height="8" rx="2"/><path d="M8 12h8"/>') ?></button>
                    <button type="button" data-cmd="undo" title="Undo"><?= $icon('<path d="M3 7v6h6"/><path d="M3.5 13a9 9 0 1 0 2.2-6.3L3 10"/>') ?></button>
                    <button type="button" data-cmd="redo" title="Redo"><?= $icon('<path d="M21 7v6h-6"/><path d="M20.5 13a9 9 0 1 1-2.2-6.3L21 10"/>') ?></button>
                </div>
                <div id="csBlockPanel">
                    <div class="cs-block-head">
                        <strong>Email Content</strong>
                    </div>
                </div>
                <div class="cs-ed-modal" id="csTypeModal">
                    <div class="panel">
                        <h2>Add Content Block</h2>
                        <p class="cs-ed-note">Choose a card. This does not create a separate template.</p>
                        <div class="cs-type-grid">
                            <button class="cs-type-tile" type="button" data-new="image_only"><div class="cs-type-demo img"></div><strong>Image Only</strong><span>Image with no mandatory caption.</span></button>
                            <button class="cs-type-tile" type="button" data-new="image_text"><div class="cs-type-demo split"></div><strong>Image + Text</strong><span>Image with optional title, description and button.</span></button>
                            <button class="cs-type-tile" type="button" data-new="callout"><div class="cs-type-demo note"></div><strong>Text Callout</strong><span>Styled information or announcement box.</span></button>
                            <button class="cs-type-tile" type="button" data-new="text"><div class="cs-type-demo"></div><strong>Standard Text</strong><span>Normal rich-text content.</span></button>
                            <button class="cs-type-tile" type="button" data-new="button"><div class="cs-type-demo note"></div><strong>Button</strong><span>Standalone call-to-action button.</span></button>
                        </div>
                        <button class="cs-ed-btn" type="button" data-close style="margin-top:10px">Cancel</button>
                    </div>
                </div>
                <div class="cs-ed-modal" id="csUploadChoice">
                    <div class="panel">
                        <h2>Where should this image go?</h2>
                        <p class="cs-ed-note">No image card is selected, so the upload will not be attached silently.</p>
                        <div style="display:flex;flex-direction:column;gap:8px">
                            <button class="cs-ed-btn" type="button" id="csChooseImageOnly">Create Image Only Card</button>
                            <button class="cs-ed-btn" type="button" id="csChooseImageText">Create Image + Text Card</button>
                            <button class="cs-ed-btn" type="button" id="csChooseLibrary">Upload to Image Library</button>
                            <button class="cs-ed-btn" type="button" data-close>Cancel</button>
                        </div>
                    </div>
                </div>
                <div class="cs-ed-modal" id="csPlaceModal">
                    <div class="panel">
                        <h2 id="csPlaceTitle">Insert into Email</h2>
                        <div id="csPlaceChoices"></div>
                        <button class="cs-ed-btn" type="button" data-close>Cancel</button>
                    </div>
                </div>
                <div class="cs-ed-modal" id="csLibraryModal">
                    <div class="panel">
                        <h2>Select Existing Image</h2>
                        <div class="cs-lib-grid" id="csLibraryGrid"></div>
                        <p class="cs-ed-note" id="csLibraryEmpty" hidden>No images in this brand library yet.</p>
                        <button class="cs-ed-btn" type="button" data-close>Close</button>
                    </div>
                </div>
                <div class="cs-mail-outer" id="csMailOuter" style="background:<?= esc($outerBg, 'attr') ?>">
                <div class="cs-ed-mail" id="csMail" style="background:<?= esc($emailBg, 'attr') ?>">
                    <div class="cs-ed-mail-head"><img id="csChromeLogo" alt="" src="<?= esc($customLogo !== '' ? $customLogo : $brandLogo, 'attr') ?>" style="width:<?= (int) $logoWidth ?>px;height:<?= (int) $logoHeight ?>px;max-width:100%;object-fit:fill;<?= ($customLogo === '' && $brandLogo === '') ? 'display:none' : '' ?>"><strong id="csChromeName"><?= esc($companyName) ?></strong><span id="csChromeTitle"><?= esc($headerTitle) ?></span></div>
                    <img id="csHeaderImage" alt="Header image" src="<?= $headerImageId > 0 ? esc(site_url('customer-support/email/templates/assets/' . $headerImageId), 'attr') : '' ?>" style="<?= $headerImageId > 0 ? 'display:block' : 'display:none' ?>;width:100%;max-width:100%;height:auto">
                    <div class="cs-ed-rule" id="csChromeRule"></div>
                    <div id="csBlockList"></div>
                    <div id="csCanvasHome">
                        <div class="cs-ed-canvas" id="csEdCanvas" contenteditable="<?= $canManage ? 'true' : 'false' ?>"><?= $body ?></div>
                    </div>
                    <img id="csFooterImage" alt="Footer image" src="<?= $footerImageId > 0 ? esc(site_url('customer-support/email/templates/assets/' . $footerImageId), 'attr') : '' ?>" style="<?= $footerImageId > 0 ? 'display:block' : 'display:none' ?>;width:100%;max-width:100%;height:auto">
                    <div class="cs-ed-foot" id="csChromeFooter"><?= esc($footerText) ?></div>
                </div>
                </div>
            </section>
            <aside class="cs-ed-card cs-ed-fields">
                <h2>Insert Dynamic Field</h2>
                <input type="search" id="csFieldSearch" placeholder="Search fields..." aria-label="Search fields" style="margin:8px 0">
                <div id="csFields">
                    <?php foreach ($fields as $group => $items): ?>
                        <div class="cs-ed-group">
                            <button type="button" data-toggle><?= esc($group) ?></button>
                            <div>
                                <?php foreach ($items as $key => $label): ?>
                                    <button class="cs-ed-field" type="button" data-token="<?= esc($key, 'attr') ?>" data-aud="<?= isset($internalKeys[$key]) ? 'both' : 'customer' ?>"><?= esc($label) ?><small>{{<?= esc($key) ?>}}</small></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </aside>
        </div>
    </form>
    <?php if ($canManage && $id > 0): ?>
        <form id="csDefaultForm" method="post" action="<?= esc(site_url('customer-support/email/templates/' . $id . '/default'), 'attr') ?>"><?= csrf_field() ?></form>
    <?php endif; ?>
    <input type="file" id="csFile" hidden>
</div>
<div class="cs-ed-modal wide" id="csFullPreview"><div class="panel cs-ed-card"><div class="cs-ed-preview-bar"><h2>Preview</h2><div style="display:flex;gap:6px;flex-wrap:wrap"><button class="cs-ed-btn active" type="button" id="csDesk">Desktop</button><button class="cs-ed-btn" type="button" id="csMob">Mobile</button><button class="cs-ed-btn" type="button" data-close>Close</button></div></div><p class="cs-ed-note" id="csPdfNote"></p><p class="cs-ed-note" id="csHtmlSize">Rendered HTML Size: —</p><p class="cs-ed-note" id="csPreviewStatus" hidden></p><iframe class="cs-ed-frame" id="csEdFrame" sandbox="" title="Email preview"></iframe></div></div>
<div class="cs-ed-modal" id="csTestModal"><div class="panel cs-ed-card"><h2>Send Test Email</h2><p class="cs-ed-note">This sends the current draft with sample data through the existing mailbox. It does not create a ticket.</p><label>Recipient Email</label><input type="email" id="csTestTo"><label>From Mailbox</label><select id="csTestBox"><?php foreach ($mailboxes as $mailbox): ?><option value="<?= (int) $mailbox['id'] ?>" <?= !empty($mailbox['is_default']) ? 'selected' : '' ?>><?= esc($mailbox['display_name'] !== '' ? $mailbox['display_name'] . ' · ' . $mailbox['email_address'] : $mailbox['email_address']) ?></option><?php endforeach; ?></select><label>Subject Preview</label><input type="text" id="csTestSubject" readonly><div style="display:flex;gap:8px;margin-top:10px"><button class="cs-ed-btn primary" type="button" id="csTestSend">Send Test Email</button><button class="cs-ed-btn" type="button" data-close>Cancel</button></div></div></div>
<div class="cs-ed-modal" id="csBtnModal"><div class="panel cs-ed-card"><h2>Button block</h2><label>Button text</label><input type="text" id="csBtnText" value="View Your Ticket"><label>Button action</label><select><option>Open Customer Ticket</option></select><p class="cs-ed-note">Destination {{ticket_link}}. Preview uses a sample portal URL and does not sign a customer in.</p><label>Background</label><input type="text" id="csBtnBg" value="#ea580c"><label>Text color</label><input type="text" id="csBtnFg" value="#ffffff"><label>Alignment</label><select id="csBtnAlign"><option value="left">Left</option><option value="center" selected>Center</option><option value="right">Right</option></select><label>Size</label><select id="csBtnSize"><option value="12">Small</option><option value="14" selected>Medium</option><option value="16">Large</option></select><label>Padding</label><input type="text" id="csBtnPad" value="10px 18px"><label>Corner radius</label><input type="text" id="csBtnRadius" value="6px"><div style="display:flex;gap:8px;margin-top:10px"><button class="cs-ed-btn primary" type="button" id="csBtnInsert">Insert</button><button class="cs-ed-btn" type="button" data-close>Close</button></div></div></div>
<div class="cs-ed-modal" id="csCropModal"><div class="panel cs-ed-card"><h2>Crop image</h2><canvas id="csCrop" width="480" height="300"></canvas><div style="display:flex;gap:8px;margin-top:10px"><button class="cs-ed-btn primary" type="button" id="csCropSave">Save crop</button><button class="cs-ed-btn" type="button" data-close>Close</button></div></div></div>
<script>
(function () {
    var form = document.getElementById('csEdForm');
    var canvas = document.getElementById('csEdCanvas');
    var editing = canvas;
    var frame = document.getElementById('csEdFrame');
    var csrfName = <?= json_encode(csrf_token()) ?>;
    var csrfHash = <?= json_encode(csrf_hash()) ?>;
    var dirty = false;
    var selectedImg = null;
    var brandLogo = <?= json_encode($brandLogo) ?>;
    var brandName = <?= json_encode($brandName) ?>;
    function mark() { dirty = true; }
    function pane(name) {
        document.querySelectorAll('[data-pane]').forEach(function (btn) { btn.classList.toggle('active', btn.getAttribute('data-pane') === name); });
        document.querySelectorAll('[data-pane-body]').forEach(function (body) { body.hidden = body.getAttribute('data-pane-body') !== name; });
        document.querySelector('.cs-ed-grid').classList.toggle('cs-cards', name === 'content');
    }
    document.querySelectorAll('[data-pane]').forEach(function (btn) { btn.addEventListener('click', function () { pane(btn.getAttribute('data-pane')); }); });
    pane('brand');
    document.getElementById('csActive').addEventListener('click', function () {
        this.classList.toggle('on');
        document.getElementById('csStatus').value = this.classList.contains('on') ? 'published' : 'draft';
        mark();
    });
    document.getElementById('csBrandAuto').addEventListener('click', function () {
        this.classList.toggle('on');
        document.getElementById('csBrandAutoVal').value = this.classList.contains('on') ? '1' : '0';
        syncChrome(); refresh(); mark();
    });
    function useEditor() {
        var node = editing && document.body.contains(editing) ? editing : canvas;
        node.focus();
        return node;
    }
    document.querySelectorAll('.cs-ed-toolbar button').forEach(function (btn) {
        btn.addEventListener('mousedown', function (event) { event.preventDefault(); });
    });
    document.querySelectorAll('[data-cmd]').forEach(function (btn) {
        btn.addEventListener('click', function () { useEditor(); document.execCommand(btn.getAttribute('data-cmd'), false, null); syncEditing(); mark(); });
    });
    document.getElementById('csEdBlock').addEventListener('change', function () { useEditor(); document.execCommand('formatBlock', false, this.value); syncEditing(); });
    document.getElementById('csEdLink').addEventListener('click', function () {
        var url = window.prompt('https link, or {{ticket_link}}');
        if (!url) return;
        if (url !== '{{ticket_link}}' && url !== '{{customer_portal_link}}' && url !== '{{company_website}}' && !/^https?:\/\//i.test(url)) return;
        useEditor(); document.execCommand('createLink', false, url); syncEditing(); mark();
    });
    document.getElementById('csEdButton').addEventListener('click', function () { document.getElementById('csBtnModal').classList.add('open'); });
    document.getElementById('csBtnInsert').addEventListener('click', function () {
        var text = document.getElementById('csBtnText').value || 'View Your Ticket';
        var css = function (value, fallback) { return /^[#a-z0-9.% ]+$/i.test(value) ? value : fallback; };
        var html = '<p style="text-align:' + document.getElementById('csBtnAlign').value + '"><a data-cs-button="ticket" href="{{ticket_link}}" style="display:inline-block;padding:' + css(document.getElementById('csBtnPad').value, '10px 18px') + ';background:' + css(document.getElementById('csBtnBg').value, '#ea580c') + ';color:' + css(document.getElementById('csBtnFg').value, '#ffffff') + ';text-decoration:none;border-radius:' + css(document.getElementById('csBtnRadius').value, '6px') + ';font-size:' + css(document.getElementById('csBtnSize').value, '14') + 'px;font-weight:700">' + text.replace(/[&<>]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;'}[c]; }) + '</a></p>';
        useEditor(); document.execCommand('insertHTML', false, html); syncEditing();
        document.getElementById('csBtnModal').classList.remove('open'); mark(); refresh();
    });
    function insertToken(token) {
        var subject = document.getElementById('csEdSubject');
        var footer = document.getElementById('csFooter');
        if (document.activeElement === subject || document.activeElement === footer) {
            var target = document.activeElement;
            var start = target.selectionStart || target.value.length;
            target.value = target.value.slice(0, start) + '{{' + token + '}}' + target.value.slice(target.selectionEnd || start);
            if (target === footer) syncChrome();
        } else {
            useEditor();
            document.execCommand('insertText', false, '{{' + token + '}}');
            syncEditing();
        }
        mark(); refresh();
    }
    document.getElementById('csFields').addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-toggle]');
        if (toggle) { toggle.nextElementSibling.hidden = !toggle.nextElementSibling.hidden; return; }
        var field = event.target.closest('[data-token]');
        if (field) insertToken(field.getAttribute('data-token'));
    });
    document.getElementById('csFieldSearch').addEventListener('input', filterAudience);
    function filterAudience() {
        var opt = document.getElementById('csEdEvent').selectedOptions[0];
        var aud = opt ? opt.getAttribute('data-audience') : 'customer';
        var q = document.getElementById('csFieldSearch').value.toLowerCase();
        document.getElementById('csConn').textContent = opt && opt.getAttribute('data-connected') === '1'
            ? 'This event is connected to acknowledgement sending when it is the published default.'
            : 'Template available — automatic sending not connected.';
        document.querySelectorAll('.cs-ed-group').forEach(function (group) {
            var visible = 0;
            group.querySelectorAll('.cs-ed-field').forEach(function (field) {
                var blocked = aud === 'internal' && field.getAttribute('data-aud') === 'customer';
                var miss = q !== '' && field.textContent.toLowerCase().indexOf(q) === -1;
                field.hidden = blocked || miss;
                if (!field.hidden) visible++;
            });
            group.hidden = visible === 0;
        });
    }
    document.getElementById('csEdEvent').addEventListener('change', function () {
        if (<?= !empty($template['is_default']) ? 'true' : 'false' ?> && !window.confirm('Changing the event removes this template as the default. Continue?')) {
            this.value = <?= json_encode($eventKey) ?>;
            return;
        }
        filterAudience(); mark(); refresh();
    });
    function syncChrome() {
        document.getElementById('csChromeName').textContent = document.getElementById('csCustomName').value;
        var logoMode = form.querySelector('[name="logo_mode"]:checked');
        var logo = logoMode && logoMode.value === 'custom' ? document.getElementById('csCustomLogo').src : brandLogo;
        var logoNode = document.getElementById('csChromeLogo');
        if (logo) { logoNode.src = logo; logoNode.style.display = 'inline-block'; }
        else { logoNode.style.display = 'none'; }
        var logoBox = logoPixels();
        logoNode.style.width = logoBox.w + 'px';
        logoNode.style.height = logoBox.h + 'px';
        logoNode.style.maxWidth = '100%';
        logoNode.style.objectFit = 'fill';
        var warn = document.getElementById('csLogoWarn');
        var natural = activeLogoNatural();
        if (natural.w > 0 && (logoBox.w > natural.w || logoBox.h > natural.h)) {
            warn.hidden = false;
            warn.textContent = 'This logo is ' + natural.w + '×' + natural.h + ' px. Displaying it larger may look soft.';
        } else {
            warn.hidden = true;
            warn.textContent = '';
        }
        document.getElementById('csChromeTitle').textContent = document.getElementById('csHeaderTitle').value || 'Customer Support';
        document.getElementById('csChromeRule').style.background = document.getElementById('csAccentText').value || '#ea580c';
        document.getElementById('csChromeFooter').textContent = document.getElementById('csFooter').value;
        document.querySelectorAll('#csEdCanvas a[data-cs-button]').forEach(function (link) {
            link.style.background = document.getElementById('csButtonText').value || '#ea580c';
        });
        var showHeader = form.querySelector('[name="show_header"][type="checkbox"]').checked;
        var showFooter = form.querySelector('[name="show_footer"][type="checkbox"]').checked;
        document.querySelector('.cs-ed-mail-head').style.display = showHeader ? 'flex' : 'none';
        document.getElementById('csChromeRule').style.display = showHeader ? 'block' : 'none';
        document.getElementById('csChromeFooter').style.display = showFooter ? 'block' : 'none';
    }
    ['csHeaderTitle','csFooter','csCustomName','csAccentText','csButtonText'].forEach(function (id) {
        var node = document.getElementById(id);
        if (!node) return;
        node.addEventListener('input', function () { syncChrome(); mark(); refresh(); });
    });
    document.getElementById('csAccent').addEventListener('input', function () { document.getElementById('csAccentText').value = this.value; syncChrome(); mark(); refresh(); });
    document.getElementById('csButton').addEventListener('input', function () { document.getElementById('csButtonText').value = this.value; syncChrome(); mark(); refresh(); });
    form.addEventListener('change', function () { syncChrome(); });
    function payload() {
        if (window.csSyncBlocks) window.csSyncBlocks();
        var data = new FormData(form);
        data.set('body_html', window.csBlockBody ? window.csBlockBody() : canvas.innerHTML);
        data.set(csrfName, csrfHash);
        return data;
    }
    var lastSubject = '';
    function refresh() {
        var body = new URLSearchParams();
        payload().forEach(function (value, key) { body.append(key, value); });
        fetch(<?= json_encode(site_url('customer-support/email/templates/preview')) ?>, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'}, body: body.toString()})
            .then(function (res) { return res.json(); })
            .then(function (data) {
                var status = document.getElementById('csPreviewStatus');
                if (!data || !data.html) {
                    if (status) { status.hidden = false; status.textContent = (data && data.error) ? data.error : 'Preview could not be updated.'; }
                    return;
                }
                if (status) { status.hidden = true; status.textContent = ''; }
                frame.srcdoc = data.html;
                lastSubject = data.subject || '';
                document.getElementById('csTestSubject').value = lastSubject;
                document.getElementById('csPdfNote').textContent = (data.pdfs && data.pdfs.length) ? ('PDF attachments: ' + data.pdfs.map(function (p) { return p.name; }).join(', ')) : 'No PDF attachments.';
                var sizeNote = document.getElementById('csHtmlSize');
                if (sizeNote && data.html_bytes) {
                    sizeNote.textContent = 'Rendered HTML Size: ' + Math.max(1, Math.round(data.html_bytes / 1024)) + ' KB. ' + (data.html_status || '');
                }
            }).catch(function () {
                var status = document.getElementById('csPreviewStatus');
                if (status) { status.hidden = false; status.textContent = 'Preview could not be updated.'; }
            });
    }
    var previewTimer = null;
    function refreshSoon() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(refresh, 300);
    }
    function setPreviewMode(mobile) {
        frame.classList.toggle('mobile', mobile);
        document.getElementById('csDesk').classList.toggle('active', !mobile);
        document.getElementById('csMob').classList.toggle('active', mobile);
    }
    document.getElementById('csPreviewOpen').addEventListener('click', function () {
        refresh();
        document.getElementById('csFullPreview').classList.add('open');
    });
    document.getElementById('csDesk').addEventListener('click', function () { setPreviewMode(false); });
    document.getElementById('csMob').addEventListener('click', function () { setPreviewMode(true); });
    document.getElementById('csTestOpen').addEventListener('click', function () { refresh(); document.getElementById('csTestModal').classList.add('open'); });
    document.getElementById('csTestSend').addEventListener('click', function () {
        if (!document.getElementById('csTestTo').value) return;
        if (!window.confirm('Send this sample test email now?')) return;
        var send = document.createElement('form');
        send.method = 'post';
        send.action = <?= json_encode($id > 0 ? site_url('customer-support/email/templates/' . $id . '/test-send') : site_url('customer-support/email/templates/0/test-send')) ?>;
        payload().forEach(function (value, key) {
            if (key === 'body_html' || key === 'subject' || key === 'event_key' || key === 'use_company_branding' || key === 'logo_mode' || key === 'logo_asset_id' || key === 'logo_width' || key === 'logo_height' || key === 'content_blocks' || key === 'display_name_mode' || key === 'custom_display_name' || key === 'header_title' || key === 'accent_color' || key === 'button_color' || key === 'footer_text' || key === 'show_header' || key === 'show_footer' || key === 'outer_background_color' || key === 'email_background_color' || key === 'header_image_asset_id' || key === 'footer_image_asset_id' || key === 'asset_ids' || key === 'pdf_include[]' || key === csrfName) {
                var input = document.createElement('input');
                input.type = 'hidden'; input.name = key; input.value = value; send.appendChild(input);
            }
        });
        var to = document.createElement('input'); to.type = 'hidden'; to.name = 'to_email'; to.value = document.getElementById('csTestTo').value; send.appendChild(to);
        var box = document.createElement('input'); box.type = 'hidden'; box.name = 'mailbox_id'; box.value = document.getElementById('csTestBox').value; send.appendChild(box);
        document.body.appendChild(send); send.submit();
    });
    document.querySelectorAll('[data-close]').forEach(function (btn) { btn.addEventListener('click', function () { btn.closest('.cs-ed-modal').classList.remove('open'); }); });
    canvas.addEventListener('input', function () { mark(); window.clearTimeout(canvas._t); canvas._t = window.setTimeout(refresh, 350); });
    canvas.addEventListener('click', function (event) { if (event.target.tagName === 'IMG') selectedImg = event.target; });
    form.addEventListener('input', function (event) { if (event.target === canvas || event.target.id === 'csImgSearch') return; mark(); window.clearTimeout(form._t); form._t = window.setTimeout(refresh, 350); });
    form.addEventListener('submit', function (event) {
        var headerOn = form.querySelector('[name="show_header"][type="checkbox"]').checked;
        var company = document.getElementById('csCustomName').value.replace(/^\s+|\s+$/g, '');
        if (headerOn && company === '') {
            event.preventDefault();
            document.getElementById('csCustomName').focus();
            window.alert('Enter a company name.');
            return;
        }
        if (window.csSyncBlocks) window.csSyncBlocks();
        document.getElementById('csEdBody').value = window.csBlockBody ? window.csBlockBody() : canvas.innerHTML;
        document.getElementById('csSave').disabled = true;
        dirty = false;
    });
    document.getElementById('csEdBack').addEventListener('click', function (event) {
        if (dirty && !window.confirm('Discard unsaved template changes?')) event.preventDefault();
    });
    window.addEventListener('beforeunload', function (event) { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
    function remember(id) {
        var box = document.getElementById('csAssetIds');
        var ids = box.value ? box.value.split(',') : [];
        if (ids.indexOf(String(id)) === -1) ids.push(String(id));
        box.value = ids.join(',');
    }
    function upload(kind) {
        if (kind !== 'replace') window.csReplaceTarget = null;
        window.csLibraryOnly = kind === 'library';
        window.csCardUpload = kind === 'card';
        if (kind === 'library' || kind === 'card') kind = 'image';
        var input = document.getElementById('csFile');
        input.accept = kind === 'pdf' ? 'application/pdf' : (kind === 'logo' ? 'image/png,image/jpeg,image/webp,image/svg+xml,.svg,.ai' : 'image/png,image/jpeg,image/webp');
        input.onchange = function () {
            if (!input.files[0]) return;
            var file = input.files[0];
            var fileName = (file.name || '').toLowerCase();
            if (kind === 'pdf') sendFile(file, kind);
            else if (kind === 'logo' && (fileName.slice(-4) === '.svg' || fileName.slice(-3) === '.ai' || file.type === 'image/svg+xml')) sendFile(file, 'logo');
            else openCrop(file, kind === 'replace' ? 'replace' : kind);
        };
        input.click();
    }
    document.getElementById('csUploadImage').addEventListener('click', function () { upload('library'); });
    document.getElementById('csEdDoc').addEventListener('click', function () {
        var file = document.querySelector('#csDocs input[type="checkbox"]:checked');
        var label = file ? file.parentNode.textContent.trim() : 'the attached PDF';
        canvas.focus();
        document.execCommand('insertText', false, 'See attached document: ' + label);
        mark();
    });
    function removeAsset(id, node) {
        if (!id) { if (node) node.remove(); return; }
        var data = new FormData();
        data.append(csrfName, csrfHash);
        data.append('template_id', <?= json_encode($id) ?>);
        fetch(<?= json_encode(site_url('customer-support/email/templates/assets/')) ?> + id + '/delete', {method:'POST', headers:{'X-Requested-With':'XMLHttpRequest'}, body:data})
            .then(function (res) { return res.json().then(function (body) { return {ok:res.ok, body:body}; }); })
            .then(function (result) {
                if (!result.ok) { window.alert(result.body && result.body.error ? result.body.error : 'This image could not be deleted.'); return; }
                imageLibrary = imageLibrary.filter(function (item) { return String(item.id) !== String(id); });
                if (String(imageSelection.assetId) === String(id)) imageSelection.assetId = 0;
                if (node) node.remove();
                renderImagePanels();
            })
            .catch(function () { window.alert('This image could not be deleted.'); });
    }
    document.getElementById('csEdImage').addEventListener('click', function () { upload('image'); });
    document.getElementById('csUploadLogo').addEventListener('click', function () { upload('logo'); form.querySelector('[name="logo_mode"][value="custom"]').checked = true; });
    document.getElementById('csUploadPdf').addEventListener('click', function () { upload('pdf'); });
    document.getElementById('csRemoveLogo').addEventListener('click', function () {
        document.getElementById('csLogoId').value = '';
        document.getElementById('csCustomLogo').style.display = 'none';
        form.querySelector('[name="logo_mode"][value="brand"]').checked = true;
        syncChrome();
        mark(); refresh();
    });
    var logoNatural = {brand:{w:0,h:0}, custom:{w:<?= (int) $logoNaturalW ?>,h:<?= (int) $logoNaturalH ?>}};
    function activeLogoNatural() {
        var mode = form.querySelector('[name="logo_mode"]:checked');
        return mode && mode.value === 'custom' ? logoNatural.custom : logoNatural.brand;
    }
    function clampLogo(value, min, max, fallback) {
        var number = parseInt(value, 10);
        if (!number) return fallback;
        if (number < min) return min;
        if (number > max) return max;
        return number;
    }
    function logoPixels() {
        return {
            w: clampLogo(document.getElementById('csLogoWidth').value, 20, 600, 28),
            h: clampLogo(document.getElementById('csLogoHeight').value, 20, 300, 28)
        };
    }
    document.getElementById('csLogoWidth').addEventListener('input', function () { syncChrome(); });
    document.getElementById('csLogoHeight').addEventListener('input', function () { syncChrome(); });
    form.querySelectorAll('[name="logo_mode"]').forEach(function (radio) {
        radio.addEventListener('change', function () { syncChrome(); mark(); refresh(); });
    });
    document.getElementById('csLogoReset').addEventListener('click', function () {
        document.getElementById('csLogoWidth').value = 28;
        document.getElementById('csLogoHeight').value = 28;
        syncChrome(); mark(); refresh();
    });
    if (brandLogo) {
        var brandProbe = new Image();
        brandProbe.onload = function () {
            logoNatural.brand.w = brandProbe.naturalWidth || 0;
            logoNatural.brand.h = brandProbe.naturalHeight || 0;
            syncChrome();
        };
        brandProbe.src = brandLogo;
    }
    var cropImg = null, cropRect = null, cropStart = null;
    function openCrop(file, kind) {
        var reader = new FileReader();
        reader.onload = function () {
            var img = new Image();
            img.onload = function () {
                cropImg = img; cropImg._kind = kind;
                var c = document.getElementById('csCrop');
                var scale = Math.min(c.width / img.width, c.height / img.height);
                img._draw = {x:(c.width-img.width*scale)/2,y:(c.height-img.height*scale)/2,w:img.width*scale,h:img.height*scale,scale:scale};
                c.getContext('2d').drawImage(img, img._draw.x, img._draw.y, img._draw.w, img._draw.h);
                document.getElementById('csCropModal').classList.add('open');
            };
            img.src = reader.result;
        };
        reader.readAsDataURL(file);
    }
    var cropCanvas = document.getElementById('csCrop');
    cropCanvas.addEventListener('mousedown', function (event) { var box = cropCanvas.getBoundingClientRect(); cropStart = {x:event.clientX-box.left,y:event.clientY-box.top}; });
    cropCanvas.addEventListener('mouseup', function (event) {
        if (!cropStart || !cropImg) return;
        var box = cropCanvas.getBoundingClientRect();
        var end = {x:event.clientX-box.left,y:event.clientY-box.top};
        cropRect = {x:Math.min(cropStart.x,end.x),y:Math.min(cropStart.y,end.y),w:Math.abs(end.x-cropStart.x),h:Math.abs(end.y-cropStart.y)};
        var d = cropImg._draw; var ctx = cropCanvas.getContext('2d');
        ctx.drawImage(cropImg, d.x, d.y, d.w, d.h); ctx.strokeStyle = '#ea580c'; ctx.strokeRect(cropRect.x, cropRect.y, cropRect.w, cropRect.h);
        cropStart = null;
    });
    document.getElementById('csCropSave').addEventListener('click', function () {
        if (!cropImg) return;
        var d = cropImg._draw; var rect = cropRect || {x:d.x,y:d.y,w:d.w,h:d.h};
        var out = document.createElement('canvas');
        out.width = Math.max(1, Math.round(rect.w / d.scale));
        out.height = Math.max(1, Math.round(rect.h / d.scale));
        out.getContext('2d').drawImage(cropImg, Math.max(0,(rect.x-d.x)/d.scale), Math.max(0,(rect.y-d.y)/d.scale), out.width, out.height, 0, 0, out.width, out.height);
        out.toBlob(function (blob) { sendFile(new File([blob], 'cropped.jpg', {type:'image/jpeg'}), cropImg._kind || 'image'); document.getElementById('csCropModal').classList.remove('open'); }, 'image/jpeg', 0.92);
    });
    function sendFile(file, kind) {
        var data = new FormData();
        data.append(csrfName, csrfHash);
        data.append('template_id', <?= json_encode($id) ?>);
        data.append('kind', kind);
        data.append('file', file);
        fetch(<?= json_encode(site_url('customer-support/email/templates/upload')) ?>, {method:'POST', body:data}).then(function (res) { return res.json(); }).then(function (data) {
            if (!data || data.error) { window.alert(data && data.error ? data.error : 'Upload failed'); return; }
            remember(data.id);
            if (kind !== 'pdf') {
                var already = imageLibrary.some(function (item) { return String(item.id) === String(data.id); });
                addThumb(data);
                if (already) window.alert('This file is already in the Image Library. The existing image will be used.');
            }
            if (window.csReplaceTarget) {
                var replaceTarget = window.csReplaceTarget;
                window.csReplaceTarget = null;
                window.csLibraryOnly = false;
                applyImageToTarget(replaceTarget, data);
                mark(); refresh();
                return;
            }
            if (window.csLibraryOnly) {
                window.csLibraryOnly = false;
                imageSelection.assetId = data.id;
                renderImagePanels();
                mark();
                return;
            }
            if (window.csCoverFor) {
                var coverCard = cardState.blocks.filter(function (block) { return block.id === window.csCoverFor; })[0];
                window.csCoverFor = '';
                if (coverCard) coverCard.cover_asset_id = data.id;
                mark(); refresh();
                return;
            }
            if (window.csCardUpload) {
                window.csCardUpload = false;
                if (window.csAssignCardImage) window.csAssignCardImage(data);
            } else if (kind === 'logo') {
                document.getElementById('csLogoId').value = data.id;
                var img = document.getElementById('csCustomLogo'); img.src = data.url; img.style.display = 'inline-block';
                logoNatural.custom.w = data.width || 0;
                logoNatural.custom.h = data.height || 0;
            } else if (kind === 'image' || kind === 'replace') {
                insertBodyImage(data, true);
            } else {
                var row = document.createElement('div'); row.className = 'cs-ed-file';
                row.innerHTML = '<label><input type="checkbox" name="pdf_include[]" value="' + data.id + '" checked> ' + data.name + '</label><span>' + Math.round(data.size/1024) + ' KB</span>';
                document.getElementById('csDocs').appendChild(row);
            }
            mark(); refresh();
        });
    }
    window.csEdAwait = <?= $csEdJson !== '' ? 'true' : 'false' ?>;
    var imageLibrary = <?= $csEdJson !== '' ? '[]' : json_encode($imageLibrary, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var imageSelection = {assetId:0, occurrence:''};
    var savedRange = null;
    var pendingImage = null;
    document.addEventListener('selectionchange', function () {
        var sel = window.getSelection();
        if (!sel || !sel.rangeCount) return;
        var node = sel.anchorNode;
        var host = node ? (node.nodeType === 1 ? node : node.parentElement) : null;
        host = host && host.closest ? host.closest('[contenteditable="true"]') : null;
        if (!host || host.id !== 'csEdCanvas') return;
        savedRange = sel.getRangeAt(0).cloneRange();
        savedRange._host = host;
    });
    function addThumb(data) {
        if (!data || !data.id || imageLibrary.some(function (item) { return String(item.id) === String(data.id); })) return;
        imageLibrary.unshift({id:data.id, name:data.name || 'Image', kind:data.kind || 'image', size:data.size || 0, width:data.width || 0, height:data.height || 0, missing:0, hash:'', copies:1, url:data.url});
        renderImagePanels();
    }
    function assetIdFromSrc(src) {
        var match = String(src || '').match(/\/assets\/(\d+)/);
        return match ? parseInt(match[1], 10) : 0;
    }
    function libraryItem(id) {
        var found = null;
        imageLibrary.forEach(function (item) { if (String(item.id) === String(id)) found = item; });
        return found;
    }
    function imageName(id) {
        var item = libraryItem(id);
        return item && item.name ? item.name : (id ? ('Image ' + id) : 'Image');
    }
    function assetUrl(id) {
        var item = libraryItem(id);
        return item && item.url ? item.url : (<?= json_encode(site_url('customer-support/email/templates/assets/')) ?> + id);
    }
    function htmlOccurrences(html, owner, place) {
        var doc = new DOMParser().parseFromString('<div id="cs-scan">' + (html || '') + '</div>', 'text/html');
        var nodes = doc.querySelectorAll('#cs-scan img');
        var rows = [];
        for (var i = 0; i < nodes.length; i++) {
            if (nodes[i].id === 'csChromeLogo' || nodes[i].id === 'csHeaderImage' || nodes[i].id === 'csFooterImage') continue;
            var assetId = assetIdFromSrc(nodes[i].getAttribute('src'));
            rows.push({key:nodes[i].getAttribute('data-cs-occ') || ('html:' + owner + ':' + i), place:place, assetId:assetId, name:imageName(assetId), owner:owner, index:i});
        }
        return rows;
    }
    function emailOccurrences() {
        var rows = [];
        var headerId = parseInt(document.getElementById('csHeaderImageId').value, 10) || 0;
        var footerId = parseInt(document.getElementById('csFooterImageId').value, 10) || 0;
        if (headerId) rows.push({key:'header', place:'Header', assetId:headerId, name:imageName(headerId)});
        if (footerId) rows.push({key:'footer', place:'Footer', assetId:footerId, name:imageName(footerId)});
        (cardState.blocks || []).forEach(function (card, index) {
            var label = 'Card ' + (index + 1) + ' — ' + (cardNames[card.type] || card.type);
            if ((card.type === 'image_only' || card.type === 'image_text') && parseInt(card.asset_id, 10)) {
                rows.push({key:'card:' + card.id, place:label, assetId:parseInt(card.asset_id, 10), name:imageName(card.asset_id), cardId:card.id});
            }
            if (card.type === 'text') {
                var html = canvas.getAttribute('data-card') === card.id ? canvas.innerHTML : (card.content.html || '');
                htmlOccurrences(html, card.id, label).forEach(function (row) { rows.push(row); });
            }
        });
        if (!cardState.blocks || !cardState.blocks.length) htmlOccurrences(canvas.innerHTML, 'body', 'Body').forEach(function (row) { rows.push(row); });
        return rows;
    }
    function occurrenceByKey(key) {
        var found = null;
        emailOccurrences().forEach(function (row) { if (row.key === key) found = row; });
        return found;
    }
    function setPlacedImage(which, asset) {
        var id = asset && asset.id ? parseInt(asset.id, 10) : 0;
        var input = document.getElementById(which === 'header' ? 'csHeaderImageId' : 'csFooterImageId');
        var img = document.getElementById(which === 'header' ? 'csHeaderImage' : 'csFooterImage');
        input.value = id > 0 ? String(id) : '';
        if (id > 0) { img.src = asset.url || assetUrl(id); img.style.display = 'block'; }
        else { img.removeAttribute('src'); img.style.display = 'none'; }
    }
    function htmlHost(owner) {
        if (owner === 'body' && (!cardState.blocks || !cardState.blocks.length)) return canvas;
        if (canvas.getAttribute('data-card') === owner) return canvas;
        return null;
    }
    function withHtml(owner, mutator) {
        var live = htmlHost(owner);
        if (live) {
            mutator(live);
            var liveCard = (cardState.blocks || []).filter(function (item) { return item.id === owner; })[0];
            if (liveCard && liveCard.type === 'text') liveCard.content.html = live.innerHTML;
            return;
        }
        var card = (cardState.blocks || []).filter(function (item) { return item.id === owner; })[0];
        if (!card) return;
        var doc = new DOMParser().parseFromString('<div id="cs-scan">' + (card.content.html || '') + '</div>', 'text/html');
        var box = doc.getElementById('cs-scan');
        mutator(box);
        card.content.html = box.innerHTML;
    }
    function findOccImg(root, row) {
        var imgs = root.querySelectorAll('img');
        for (var i = 0; i < imgs.length; i++) {
            if (imgs[i].getAttribute('data-cs-occ') === row.key) return imgs[i];
        }
        return typeof row.index === 'number' ? (imgs[row.index] || null) : null;
    }
    function insertBodyImage(data, allowEnd) {
        var selected = (typeof selectedCard === 'function') ? selectedCard() : null;
        var host = savedRange && savedRange._host && document.body.contains(savedRange._host) ? savedRange._host : null;
        var textReady = host && (!cardState.blocks.length || (selected && selected.type === 'text' && canvas.getAttribute('data-card') === selected.id));
        if (!textReady) {
            var texts = (cardState.blocks || []).filter(function (card) { return card.type === 'text'; });
            if (!texts.length && !cardState.blocks.length && allowEnd) {
                if (!window.confirm('No cursor position is saved. Insert the image at the end of the email body?')) return;
            } else {
                chooseTextTarget(data, texts);
                return;
            }
        }
        var html = '<img data-cs-occ="occ' + Date.now() + '" src="' + data.url + '" alt="" style="max-width:100%;height:auto">';
        var target = textReady ? host : canvas;
        target.focus();
        if (textReady) {
            var sel = window.getSelection();
            sel.removeAllRanges();
            try { sel.addRange(savedRange); } catch (error) {}
            document.execCommand('insertHTML', false, html);
        } else target.insertAdjacentHTML('beforeend', html);
        if (selected && selected.type === 'text') selected.content.html = canvas.innerHTML;
        if (window.csSyncBlocks) window.csSyncBlocks();
        mark(); refresh(); renderImagePanels();
    }
    function chooseTextTarget(data, texts) {
        var box = document.getElementById('csPlaceChoices');
        document.getElementById('csPlaceTitle').textContent = 'Choose a text position';
        box.innerHTML = '';
        if (!texts.length) {
            var note = document.createElement('p');
            note.className = 'cs-ed-note';
            note.textContent = 'Click in a Standard Text block where the image should go, then insert it again.';
            box.appendChild(note);
        }
        texts.forEach(function (card, index) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'cs-ed-btn';
            button.textContent = 'Card ' + (cardState.blocks.indexOf(card) + 1) + ' — Standard Text';
            button.addEventListener('click', function () {
                document.getElementById('csPlaceModal').classList.remove('open');
                cardSelected = card.id;
                loadCard(card);
                renderCards();
                savedRange = null;
                if (!window.confirm('Insert at the end of this Standard Text block?')) return;
                card.content.html = (card.content.html || '') + '<img data-cs-occ="occ' + Date.now() + '" src="' + data.url + '" alt="" style="max-width:100%;height:auto">';
                if (canvas.getAttribute('data-card') === card.id) canvas.innerHTML = card.content.html;
                if (window.csSyncBlocks) window.csSyncBlocks();
                mark(); refresh(); renderImagePanels();
            });
            box.appendChild(button);
        });
        document.getElementById('csPlaceModal').classList.add('open');
    }
    function chooseCardTarget(type, data) {
        var box = document.getElementById('csPlaceChoices');
        document.getElementById('csPlaceTitle').textContent = type === 'image_only' ? 'Image Only Card' : 'Image + Text Card';
        box.innerHTML = '';
        cardState.blocks.forEach(function (card, index) {
            if (card.type !== type) return;
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'cs-ed-btn';
            button.textContent = 'Card ' + (index + 1);
            button.addEventListener('click', function () {
                document.getElementById('csPlaceModal').classList.remove('open');
                assignCardImage(card, data);
            });
            box.appendChild(button);
        });
        var create = document.createElement('button');
        create.type = 'button';
        create.className = 'cs-ed-btn primary';
        create.textContent = 'Create new card';
        create.addEventListener('click', function () {
            document.getElementById('csPlaceModal').classList.remove('open');
            var card = addCard(type);
            if (card) assignCardImage(card, data);
        });
        box.appendChild(create);
        document.getElementById('csPlaceModal').classList.add('open');
    }
    function assignCardImage(card, data) {
        card.asset_id = parseInt(data.id, 10) || 0;
        card.cover_asset_id = 0;
        cardSelected = card.id;
        loadCard(card);
        renderCards();
        mark(); refresh();
    }
    function applyImageToTarget(row, data) {
        if (!row || !data) return;
        if (row.key === 'header') setPlacedImage('header', data);
        else if (row.key === 'footer') setPlacedImage('footer', data);
        else if (row.cardId) {
            var card = cardState.blocks.filter(function (item) { return item.id === row.cardId; })[0];
            if (card) assignCardImage(card, data);
        } else if (row.owner) {
            withHtml(row.owner, function (root) {
                var img = findOccImg(root, row);
                if (!img) return;
                img.src = data.url;
                img.setAttribute('data-asset', data.id);
            });
        }
        renderImagePanels();
    }
    function removeOccurrence(row) {
        if (!row || !window.confirm('Remove this image from the email? The uploaded file stays in the Image Library.')) return;
        if (row.key === 'header') setPlacedImage('header', null);
        else if (row.key === 'footer') setPlacedImage('footer', null);
        else if (row.cardId) {
            var card = cardState.blocks.filter(function (item) { return item.id === row.cardId; })[0];
            if (!card) return;
            card.asset_id = 0;
            card.cover_asset_id = 0;
            renderCards();
        } else if (row.owner) {
            withHtml(row.owner, function (root) {
                var img = findOccImg(root, row);
                if (img && img.parentNode) img.parentNode.removeChild(img);
            });
        }
        if (imageSelection.occurrence === row.key) imageSelection.occurrence = '';
        if (window.csSyncBlocks) window.csSyncBlocks();
        mark(); refresh(); renderImagePanels();
    }
    function openInsert(data) {
        pendingImage = data;
        var box = document.getElementById('csPlaceChoices');
        document.getElementById('csPlaceTitle').textContent = 'Insert into Email';
        box.innerHTML = '';
        [['header','Header'],['body','Body — at cursor position'],['image_only','Image Only Card'],['image_text','Image + Text Card'],['footer','Footer']].forEach(function (choice) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'cs-ed-btn';
            button.textContent = choice[1];
            button.addEventListener('click', function () {
                document.getElementById('csPlaceModal').classList.remove('open');
                if (choice[0] === 'header') { setPlacedImage('header', data); mark(); refresh(); renderImagePanels(); }
                else if (choice[0] === 'footer') { setPlacedImage('footer', data); mark(); refresh(); renderImagePanels(); }
                else if (choice[0] === 'body') insertBodyImage(data, true);
                else chooseCardTarget(choice[0], data);
            });
            box.appendChild(button);
        });
        document.getElementById('csPlaceModal').classList.add('open');
    }
    function imageCardNode(item, mode) {
        var card = document.createElement('div');
        card.className = 'cs-img-card' + ((mode === 'library' && String(imageSelection.assetId) === String(item.id)) || (mode === 'used' && imageSelection.occurrence === item.key) ? ' on' : '');
        card.setAttribute('data-id', item.assetId || item.id || '');
        card.setAttribute('data-insert', item.url || assetUrl(item.assetId || item.id));
        var missing = item.missing || (libraryItem(item.assetId || item.id) && libraryItem(item.assetId || item.id).missing);
        if (missing) {
            var blank = document.createElement('div');
            blank.className = 'cs-img-missing';
            blank.textContent = 'Preview unavailable';
            card.appendChild(blank);
        } else {
            var img = document.createElement('img');
            img.alt = item.name || 'Image';
            img.src = item.url || assetUrl(item.assetId || item.id);
            img.addEventListener('error', function () {
                var blank = document.createElement('div');
                blank.className = 'cs-img-missing';
                blank.textContent = 'Preview unavailable';
                img.replaceWith(blank);
            });
            card.appendChild(img);
        }
        var name = document.createElement('div');
        name.className = 'cs-img-name';
        name.textContent = item.name || 'Image';
        name.title = item.name || '';
        var meta = document.createElement('div');
        meta.className = 'cs-img-meta';
        if (mode === 'used') meta.textContent = item.place;
        else meta.textContent = (emailOccurrences().some(function (row) { return String(row.assetId) === String(item.id); }) ? 'Used in this email' : 'Unused') + (item.copies > 1 ? ' · Identical file, separate upload' : '');
        card.appendChild(name);
        card.appendChild(meta);
        var menuButton = document.createElement('button');
        menuButton.type = 'button';
        menuButton.className = 'cs-img-menu';
        menuButton.textContent = '···';
        menuButton.title = 'Image actions';
        var pop = document.createElement('div');
        pop.className = 'cs-img-pop';
        pop.hidden = true;
        var actions = mode === 'used'
            ? [{label:'Replace Image', run:function () { imageSelection.occurrence = item.key; window.csReplaceTarget = item; upload('replace'); }}, {label:'Remove from Email', run:function () { removeOccurrence(item); }}, {label:'View Details', run:function () { showImageDetail(item); }}]
            : [{label:'Insert into Email', run:function () { imageSelection.assetId = item.id; openInsert(item); }}, imageSelection.occurrence ? {label:'Replace Selected Image', run:function () { var row = occurrenceByKey(imageSelection.occurrence); if (!row) { window.alert('Select an image in this email first.'); return; } applyImageToTarget(row, item); mark(); refresh(); }} : null, {label:'Delete from Library', run:function () { deleteLibraryImage(item); }}, {label:'View Details', run:function () { showImageDetail(item); }}];
        actions.forEach(function (action) {
            if (!action) return;
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = action.label;
            button.addEventListener('click', function (event) { event.stopPropagation(); pop.hidden = true; action.run(); });
            pop.appendChild(button);
        });
        menuButton.addEventListener('click', function (event) {
            event.stopPropagation();
            document.querySelectorAll('.cs-img-pop').forEach(function (other) { if (other !== pop) other.hidden = true; });
            pop.hidden = !pop.hidden;
        });
        card.addEventListener('click', function () {
            if (mode === 'library') { imageSelection.assetId = item.id; showImageDetail(item); }
            else { imageSelection.occurrence = item.key; imageSelection.assetId = item.assetId || 0; showImageDetail(item); }
            renderImagePanels();
        });
        card.appendChild(menuButton);
        card.appendChild(pop);
        return card;
    }
    function showImageDetail(item) {
        var bits = [item.name || imageName(item.assetId || item.id)];
        if (item.place) bits.push(item.place);
        var lib = libraryItem(item.assetId || item.id);
        if (lib && lib.missing) bits.push('Preview unavailable. The file could not be loaded.');
        else if (lib && lib.copies > 1) bits.push('This is a separate upload with the same file contents.');
        document.getElementById('csImgDetail').textContent = bits.join(' · ');
    }
    function deleteLibraryImage(item) {
        if (emailOccurrences().some(function (row) { return String(row.assetId) === String(item.id); }) || String(document.getElementById('csLogoId').value) === String(item.id)) {
            window.alert('Remove this image from the email before deleting it from the library.');
            return;
        }
        if (!window.confirm('Delete this unused image from the library?')) return;
        removeAsset(item.id);
    }
    function renderImagePanels() {
        var used = document.getElementById('csImgUsed');
        var thumbs = document.getElementById('csThumbs');
        if (!used || !thumbs) return;
        used.innerHTML = '';
        var rows = emailOccurrences();
        if (!rows.length) {
            var empty = document.createElement('p');
            empty.className = 'cs-ed-note';
            empty.textContent = 'No images are inserted in this email yet.';
            used.appendChild(empty);
        } else {
            var grid = document.createElement('div');
            grid.className = 'cs-ed-thumbs';
            rows.forEach(function (row) { grid.appendChild(imageCardNode(row, 'used')); });
            used.appendChild(grid);
        }
        var query = (document.getElementById('csImgSearch').value || '').toLowerCase();
        var sort = document.getElementById('csImgSort').value;
        var items = imageLibrary.filter(function (item) { return !query || String(item.name || '').toLowerCase().indexOf(query) !== -1; });
        items.sort(function (a, b) {
            if (sort === 'name') return String(a.name).localeCompare(String(b.name));
            if (sort === 'used') return (emailOccurrences().some(function (row) { return String(row.assetId) === String(b.id); }) - emailOccurrences().some(function (row) { return String(row.assetId) === String(a.id); }));
            return (parseInt(b.id, 10) || 0) - (parseInt(a.id, 10) || 0);
        });
        thumbs.innerHTML = '';
        if (!items.length) {
            var none = document.createElement('p');
            none.className = 'cs-ed-note';
            none.textContent = 'No images in this brand library yet.';
            thumbs.appendChild(none);
        }
        items.forEach(function (item) { thumbs.appendChild(imageCardNode(item, 'library')); });
    }
    document.querySelectorAll('[data-img-view]').forEach(function (button) {
        button.addEventListener('click', function () {
            var view = button.getAttribute('data-img-view');
            document.querySelectorAll('[data-img-view]').forEach(function (tab) { tab.classList.toggle('on', tab === button); });
            document.getElementById('csImgUsed').hidden = view !== 'used';
            document.getElementById('csImgLibrary').hidden = view !== 'library';
            renderImagePanels();
        });
    });
    document.getElementById('csImgSearch').addEventListener('keydown', function (event) { if (event.key === 'Enter') event.preventDefault(); });
    document.getElementById('csImgSearch').addEventListener('input', renderImagePanels);
    document.getElementById('csImgSort').addEventListener('change', renderImagePanels);
    document.addEventListener('click', function () { document.querySelectorAll('.cs-img-pop').forEach(function (pop) { pop.hidden = true; }); });
    document.querySelectorAll('[data-align]').forEach(function (btn) {
        btn.addEventListener('click', function () { if (selectedImg) { selectedImg.style.display = 'block'; selectedImg.style.margin = btn.getAttribute('data-align') === 'center' ? '0 auto' : (btn.getAttribute('data-align') === 'right' ? '0 0 0 auto' : '0'); mark(); refresh(); } });
    });
    document.getElementById('csImgWidth').addEventListener('change', function () { if (selectedImg && this.value) { selectedImg.style.width = this.value + 'px'; mark(); refresh(); } });
    document.getElementById('csImgAlt').addEventListener('change', function () { if (selectedImg) { selectedImg.alt = this.value; mark(); } });
    var cardState = <?= json_encode(array(
        'blocks' => isset($layout['content_blocks']) && is_array($layout['content_blocks']) ? $layout['content_blocks'] : array(),
        'defaults' => isset($layout['new_card_defaults']) && is_array($layout['new_card_defaults']) ? $layout['new_card_defaults'] : array()
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    if (!cardState.blocks) cardState.blocks = [];
    if (!cardState.defaults) cardState.defaults = {};
    var cardSelected = cardState.blocks.length ? cardState.blocks[0].id : '';
    var cardLoading = false;
    var cardNames = {image_only:'Image Only', image_text:'Image + Text', callout:'Text Callout', text:'Standard Text', button:'Button'};
    function cardLook() {
        var look = {style:'minimal', background:'#ffffff', border_color:'#e5e7eb', border_width:1, border_radius:12, padding:16, gap:12, image_width:'100%', image_height:'auto', fit:'contain', alignment:'center', layout:'image_left', split:40, column_gap:'medium', heading_color:'#111827', text_color:'#374151', button_bg:'#ea580c', button_text:'#ffffff'};
        Object.keys(look).forEach(function (key) { if (cardState.defaults && cardState.defaults[key] !== undefined && cardState.defaults[key] !== '') look[key] = cardState.defaults[key]; });
        return look;
    }
    function cardId() {
        var chars = 'abcdef0123456789', id = 'card_', i;
        for (i = 0; i < 10; i++) id += chars.charAt(Math.floor(Math.random() * chars.length));
        return id;
    }
    function cardImageCount() {
        return cardState.blocks.filter(function (block) { return block.type === 'image_only' || block.type === 'image_text' || block.type === 'callout'; }).length;
    }
    function selectedCard() {
        for (var i = 0; i < cardState.blocks.length; i++) if (cardState.blocks[i].id === cardSelected) return cardState.blocks[i];
        return null;
    }
    function blankCard(type) {
        return {id:cardId(), type:type, asset_id:0, cover_asset_id:0, content:{alt:'', link:'', heading:'', text:'', button:type === 'button' ? 'View Your Ticket' : '', button_url:type === 'button' ? '{{ticket_link}}' : '', caption:'', show_caption:0, icon:type === 'callout' ? 'clock' : 'none', html:''}, appearance:cardLook()};
    }
    function showCardFields(type) {
        document.querySelectorAll('[data-for]').forEach(function (node) {
            var allow = node.getAttribute('data-for').split(' ');
            node.hidden = allow.indexOf(type) === -1;
        });
    }
    function readAppearance() {
        var width = parseInt(document.getElementById('csCardWidth').value, 10) || 100;
        var unit = document.getElementById('csCardWidthUnit').value;
        if (unit === '%') width = Math.max(10, Math.min(100, width));
        else width = Math.max(20, Math.min(600, width));
        var heightMode = document.getElementById('csCardHeightMode').value;
        var height = parseInt(document.getElementById('csCardHeight').value, 10) || 240;
        height = Math.max(20, Math.min(400, height));
        var borderWidth = parseInt(document.getElementById('csCardBorderWidth').value, 10);
        var padding = parseInt(document.getElementById('csCardPad').value, 10);
        var gap = parseInt(document.getElementById('csCardGap').value, 10);
        var radius = parseInt(document.getElementById('csCardRadius').value, 10);
        if (isNaN(borderWidth) || borderWidth < 0) borderWidth = 0;
        if (borderWidth > 4) borderWidth = 4;
        if (isNaN(padding) || padding < 0) padding = 0;
        if (padding > 40) padding = 40;
        if (isNaN(gap) || gap < 0) gap = 0;
        if (gap > 40) gap = 40;
        if (isNaN(radius) || radius < 0) radius = 0;
        if (radius > 24) radius = 24;
        return {
            style: document.getElementById('csCardStyle').value,
            background: document.getElementById('csCardBgHex').value || '#ffffff',
            border_color: document.getElementById('csCardBorder').value || '#e5e7eb',
            border_width: borderWidth,
            border_radius: radius,
            padding: padding,
            gap: gap,
            image_width: width + unit,
            image_height: heightMode === 'auto' ? 'auto' : (height + 'px'),
            fit: document.getElementById('csCardFit').value,
            alignment: document.getElementById('csCardAlign').value,
            layout: document.getElementById('csCardLayout').value,
            split: parseInt(document.getElementById('csCardSplit').value, 10) || 40,
            column_gap: document.getElementById('csCardColumnGap').value || 'medium',
            heading_color: '#111827',
            text_color: '#374151',
            button_bg: '#ea580c',
            button_text: '#ffffff'
        };
    }
    function ensureChoice(select, value) {
        var text = String(value);
        var found = false;
        Array.prototype.forEach.call(select.options, function (opt) { if (opt.value === text) found = true; });
        if (!found) {
            var extra = document.createElement('option');
            extra.value = text;
            extra.textContent = text + ' px';
            select.appendChild(extra);
        }
        select.value = text;
    }
    function syncLayoutFields() {
        var layout = document.getElementById('csCardLayout').value;
        document.getElementById('csSplitRow').hidden = layout !== 'image_left' && layout !== 'image_right';
    }
    function safeCardLink(value) {
        var raw = (value || '').trim();
        return raw === '' || /^\{\{(ticket_link|customer_portal_link|company_website)\}\}$/.test(raw) || /^https?:\/\//i.test(raw);
    }
    function applyFace(face, row, look) {
        var width = parseInt(look.border_width, 10);
        if (isNaN(width) || width < 0) width = 0;
        face.style.background = look.background || '#ffffff';
        face.style.border = width + 'px solid ' + (look.border_color || '#e5e7eb');
        face.style.borderRadius = (parseInt(look.border_radius, 10) || 0) + 'px';
        face.style.padding = (parseInt(look.padding, 10) || 0) + 'px';
        face.style.boxShadow = look.style === 'elevated' ? '0 8px 24px rgba(15,23,42,.12)' : '';
        var gap = parseInt(look.gap, 10);
        row.style.marginBottom = (isNaN(gap) ? 0 : gap) + 'px';
    }
    function paintCard(row, look) {
        var face = document.createElement('div');
        face.className = 'cs-block-face';
        applyFace(face, row, look);
        return face;
    }
    function paintLive(card) {
        var row = document.querySelector('#csBlockList > [data-id="' + card.id + '"]');
        var face = row ? row.querySelector('.cs-block-face') : null;
        if (!face) { renderCards(); return; }
        applyFace(face, row, card.appearance || {});
        var photo = row.querySelector('.cs-card-photo');
        if (photo) paintImage(photo, card.appearance || {});
        var pair = row.querySelector('.cs-pair');
        if (pair && card.type === 'image_text') {
            var look = card.appearance || {};
            var layout = look.layout || 'image_left';
            var split = parseInt(look.split, 10) || 40;
            if ([30, 40, 50, 60, 70].indexOf(split) === -1) split = 40;
            var horizontal = layout === 'image_left' || layout === 'image_right';
            pair.className = 'cs-pair gap-' + (look.column_gap || 'medium') + (horizontal ? '' : ' stack');
            var media = pair.querySelector('.cs-pair-media');
            var textCol = pair.querySelector('.cs-pair-copy-wrap');
            if (media) media.style.flex = horizontal ? ('0 0 ' + split + '%') : '1 1 auto';
            if (textCol) textCol.style.flex = horizontal ? ('1 1 ' + (100 - split) + '%') : '1 1 auto';
            if (media && textCol) {
                var textFirst = layout === 'image_right' || layout === 'text_top';
                var lead = textFirst ? textCol : media;
                if (pair.firstElementChild !== lead) pair.insertBefore(lead, pair.firstElementChild);
            }
            var copy = pair.querySelector('.cs-pair-copy');
            if (copy && document.activeElement && document.activeElement.id === 'csCardText') copy.innerHTML = card.content.html || '';
            var liveHeading = textCol ? textCol.querySelector('.cs-live-heading') : null;
            if (card.content.heading) {
                if (!liveHeading && textCol) {
                    liveHeading = document.createElement('strong');
                    liveHeading.className = 'cs-live-heading';
                    liveHeading.style.display = 'block';
                    liveHeading.style.marginBottom = '6px';
                    textCol.insertBefore(liveHeading, textCol.firstChild);
                }
                if (liveHeading) liveHeading.textContent = card.content.heading;
            } else if (liveHeading) liveHeading.parentNode.removeChild(liveHeading);
            var liveButton = textCol ? textCol.querySelector('.cs-live-button') : null;
            if (card.content.button && card.content.button_url) {
                if (!liveButton && textCol) {
                    liveButton = document.createElement('div');
                    liveButton.className = 'cs-ed-note cs-live-button';
                    textCol.appendChild(liveButton);
                }
                if (liveButton) liveButton.textContent = card.content.button;
            } else if (liveButton) liveButton.parentNode.removeChild(liveButton);
        }
        var callIcon = row.querySelector('.cs-call-icon');
        if (callIcon) {
            callIcon.textContent = card.content.icon === 'clock' ? '\u23F1' : (card.content.icon === 'info' ? '\u2139' : '');
            callIcon.hidden = !card.content.icon || card.content.icon === 'none';
            callIcon.style.color = (card.appearance && card.appearance.heading_color) || '#111827';
        }
        var callHeading = row.querySelector('.cs-call-heading');
        if (callHeading) callHeading.style.color = (card.appearance && card.appearance.heading_color) || '#111827';
        if (callHeading && document.activeElement && document.activeElement.id === 'csCardHeading') callHeading.textContent = card.content.heading || '';
        var callText = row.querySelector('.cs-call-text');
        if (callText) callText.style.color = (card.appearance && card.appearance.text_color) || '#374151';
        if (callText && document.activeElement && document.activeElement.id === 'csCardText') callText.innerHTML = card.content.html || '';
        if (callHeading) callHeading.classList.toggle('cs-call-hint', !(card.content.heading || '').trim() && !(card.content.text || '').trim());
        var cta = row.querySelector('.cs-live-cta');
        if (cta) cta.textContent = card.content.button || '';
    }
    function paintImage(photo, look) {
        var width = look.image_width || '100%';
        var height = !look.image_height || look.image_height === 'auto' ? 'auto' : look.image_height;
        var fit = look.fit || 'contain';
        photo.style.maxWidth = '100%';
        photo.style.display = 'block';
        photo.style.border = '0';
        photo.style.borderRadius = (parseInt(look.border_radius, 10) || 0) + 'px';
        photo.style.margin = look.alignment === 'center' ? '0 auto' : (look.alignment === 'right' ? '0 0 0 auto' : '0');
        if (fit === 'original') {
            photo.style.width = 'auto';
            photo.style.height = 'auto';
            photo.style.objectFit = 'contain';
            return;
        }
        photo.style.width = width;
        photo.style.height = (height === 'auto' && fit === 'cover') ? '180px' : height;
        photo.style.objectFit = fit === 'cover' ? 'cover' : (fit === 'stretch' ? 'fill' : 'contain');
    }
    function loadCard(card) {
        cardLoading = true;
        var look = card ? card.appearance : cardLook();
        var content = card ? card.content : {};
        document.getElementById('csCardStyle').value = look.style || 'minimal';
        var width = String(look.image_width || '100%');
        document.getElementById('csCardWidthUnit').value = width.indexOf('px') !== -1 ? 'px' : '%';
        document.getElementById('csCardWidth').value = parseInt(width, 10) || 100;
        document.getElementById('csCardHeightMode').value = !look.image_height || look.image_height === 'auto' ? 'auto' : 'px';
        document.getElementById('csCardHeight').value = parseInt(look.image_height, 10) || 240;
        document.getElementById('csCardFit').value = look.fit || 'contain';
        document.getElementById('csCardAlign').value = look.alignment || 'center';
        document.getElementById('csCardRadius').value = look.border_radius || 0;
        document.getElementById('csCardRadiusLabel').textContent = (look.border_radius || 0) + ' px';
        document.getElementById('csCardBg').value = look.background || '#ffffff';
        document.getElementById('csCardBgHex').value = look.background || '#ffffff';
        document.getElementById('csCardBorder').value = look.border_color || '#e5e7eb';
        ensureChoice(document.getElementById('csCardBorderWidth'), look.border_width != null ? look.border_width : 1);
        ensureChoice(document.getElementById('csCardPad'), look.padding != null ? look.padding : 16);
        document.getElementById('csCardGap').value = look.gap != null ? look.gap : 12;
        document.getElementById('csCardLayout').value = look.layout || 'image_left';
        document.getElementById('csCardSplit').value = String(look.split || 40);
        document.getElementById('csCardColumnGap').value = look.column_gap || 'medium';
        syncLayoutFields();
        document.getElementById('csCardIcon').value = content.icon || 'none';
        document.getElementById('csCardHeading').value = content.heading || '';
        document.getElementById('csCardText').value = content.text || '';
        document.getElementById('csCardButton').value = content.button || '';
        document.getElementById('csCardButtonUrl').value = content.button_url || '';
        document.getElementById('csCardAlt').value = content.alt || '';
        document.getElementById('csCardLink').value = content.link || '';
        document.getElementById('csCardCaption').value = content.caption || '';
        document.getElementById('csCardCaptionOn').checked = !!content.show_caption;
        showCardFields(card ? card.type : 'image_only');
        cardLoading = false;
    }
    function writeCard() {
        if (cardLoading) return;
        var scope = document.getElementById('csApplyScope').value;
        var look = readAppearance();
        if (scope === 'defaults') {
            cardState.defaults = look;
            return;
        }
        if (scope !== 'card') return;
        var card = selectedCard();
        if (!card) return;
        card.appearance = look;
        card.content.alt = document.getElementById('csCardAlt').value;
        card.content.link = document.getElementById('csCardLink').value;
        card.content.caption = document.getElementById('csCardCaption').value;
        card.content.show_caption = document.getElementById('csCardCaptionOn').checked ? 1 : 0;
        card.content.heading = document.getElementById('csCardHeading').value;
        card.content.text = document.getElementById('csCardText').value;
        if (document.activeElement && document.activeElement.id === 'csCardText') {
            card.content.html = card.content.text ? ('<p>' + card.content.text.replace(/[&<>]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;'}[c]; }).replace(/\n/g, '<br>') + '</p>') : '';
        }
        card.content.button = document.getElementById('csCardButton').value;
        card.content.button_url = document.getElementById('csCardButtonUrl').value;
        card.content.icon = document.getElementById('csCardIcon').value;
        if (card.type === 'text') card.content.html = canvas.innerHTML;
        paintLive(card);
    }
    function renderCards() {
        var list = document.getElementById('csBlockList');
        var select = document.getElementById('csCardSelect');
        var home = document.getElementById('csCanvasHome');
        var held = selectedCard();
        if (held && held.type === 'text' && canvas.getAttribute('data-card') === held.id) held.content.html = canvas.innerHTML;
        if (canvas.parentNode !== home) home.appendChild(canvas);
        list.innerHTML = '';
        select.innerHTML = '';
        var current = selectedCard();
        if (!cardState.blocks.length) {
            var emptyOption = document.createElement('option');
            emptyOption.value = '';
            emptyOption.textContent = 'No cards added yet';
            select.appendChild(emptyOption);
            select.disabled = true;
            home.hidden = false;
            canvas.hidden = false;
            document.getElementById('csCardEmpty').hidden = false;
            document.getElementById('csCardTools').hidden = true;
            cardSelected = '';
            editing = canvas;
            if (typeof renderImagePanels === 'function') renderImagePanels();
            return;
        }
        select.disabled = false;
        document.getElementById('csCardEmpty').hidden = true;
        document.getElementById('csCardTools').hidden = false;
        if (!current) {
            cardSelected = cardState.blocks[0].id;
            current = cardState.blocks[0];
            loadCard(current);
        }
        cardState.blocks.forEach(function (card, index) {
            var option = document.createElement('option');
            option.value = card.id;
            option.textContent = 'Card ' + (index + 1) + ' — ' + (cardNames[card.type] || card.type);
            if (card.id === cardSelected) option.selected = true;
            select.appendChild(option);
            var row = document.createElement('div');
            row.className = 'cs-block' + (card.id === cardSelected ? ' selected' : '');
            row.setAttribute('data-id', card.id);
            if (!card.content) card.content = {};
            if (!card.appearance) card.appearance = cardLook();
            var face = paintCard(row, card.appearance);
            var top = document.createElement('div');
            top.className = 'cs-block-top';
            top.innerHTML = '<button type="button" class="cs-block-handle" title="Drag">::</button><strong></strong><span style="flex:1"></span><button type="button" data-up="' + card.id + '">Up</button><button type="button" data-down="' + card.id + '">Down</button><button type="button" data-copy="' + card.id + '">Duplicate</button><button type="button" data-del="' + card.id + '">Delete</button>';
            top.querySelector('strong').textContent = (index + 1) + ' ' + (cardNames[card.type] || '');
            top.querySelector('.cs-block-handle').setAttribute('draggable', 'true');
            var body = document.createElement('div');
            if (card.type === 'image_text') {
                body.appendChild(buildImageText(card));
            } else if (card.type === 'image_only') {
                body.appendChild(buildImageSlot(card));
            }
            if (card.type === 'callout') body.appendChild(buildCallout(card));
            if (card.type === 'button' && card.content.button && card.content.button_url) {
                var cta = document.createElement('span');
                cta.className = 'cs-live-cta';
                cta.textContent = card.content.button;
                cta.style.cssText = 'display:inline-block;margin-top:8px;padding:8px 14px;background:' + (card.appearance.button_bg || '#ea580c') + ';color:' + (card.appearance.button_text || '#ffffff') + ';border-radius:6px;font-weight:700';
                body.appendChild(cta);
            }
            if (card.type === 'text') {
                if (card.id === cardSelected) {
                    if (canvas.getAttribute('data-card') !== card.id) {
                        canvas.innerHTML = card.content.html || '';
                        canvas.setAttribute('data-card', card.id);
                    }
                    canvas.hidden = false;
                    canvas.setAttribute('data-card-edit', card.id);
                    body.appendChild(canvas);
                    editing = canvas;
                } else {
                    var preview = document.createElement('div');
                    preview.className = 'cs-ed-canvas';
                    preview.innerHTML = card.content.html || '';
                    preview.addEventListener('click', function (event) {
                        var link = event.target.closest('a');
                        if (link) event.preventDefault();
                    });
                    body.appendChild(preview);
                }
            }
            face.appendChild(body);
            row.appendChild(top);
            row.appendChild(face);
            row.addEventListener('click', function (event) {
                var editorHit = event.target.closest('[data-card-edit]');
                if (editorHit) {
                    if (card.id !== cardSelected) {
                        var focusSelector = editorHit.classList.contains('cs-call-text') ? '.cs-call-text' : (editorHit.classList.contains('cs-call-heading') ? '.cs-call-heading' : '[data-card-edit]');
                        cardSelected = card.id;
                        loadCard(card);
                        renderCards();
                        var nextEditor = document.querySelector('#csBlockList > [data-id="' + card.id + '"] ' + focusSelector);
                        if (nextEditor) nextEditor.focus();
                    }
                    return;
                }
                if (event.target.closest('button') || card.id === cardSelected) return;
                cardSelected = card.id;
                loadCard(card);
                renderCards();
            });
            list.appendChild(row);
        });
        if (!current || current.type !== 'text') {
            home.hidden = true;
            canvas.hidden = true;
            canvas.removeAttribute('data-card-edit');
        } else {
            home.hidden = true;
        }
        if (typeof renderImagePanels === 'function') renderImagePanels();
    }
    function buildImageSlot(card) {
        var slot = document.createElement('div');
        if (card.asset_id) {
            var photo = document.createElement('img');
            photo.className = 'cs-card-photo';
            photo.alt = card.content.alt || '';
            photo.src = <?= json_encode(site_url('customer-support/email/templates/assets/')) ?> + card.asset_id;
            paintImage(photo, card.appearance || {});
            slot.appendChild(photo);
        } else {
            slot.className = 'cs-card-empty';
            slot.innerHTML = 'No image selected<br><button type="button" data-pick="' + card.id + '">Select Existing Image</button> <button type="button" data-upload="' + card.id + '">Upload New Image</button>';
        }
        return slot;
    }
    function buildImageText(card) {
        var look = card.appearance || {};
        var layout = look.layout || 'image_left';
        var split = parseInt(look.split, 10) || 40;
        if ([30, 40, 50, 60, 70].indexOf(split) === -1) split = 40;
        var horizontal = layout === 'image_left' || layout === 'image_right';
        var pair = document.createElement('div');
        pair.className = 'cs-pair gap-' + (look.column_gap || 'medium') + (horizontal ? '' : ' stack');
        var media = buildImageSlot(card);
        media.className = (media.className ? media.className + ' ' : '') + 'cs-pair-media';
        if (horizontal) media.style.flex = '0 0 ' + split + '%';
        else media.style.flex = '1 1 auto';
        var copy = document.createElement('div');
        copy.className = 'cs-pair-copy';
        copy.setAttribute('contenteditable', <?= $canManage ? "'true'" : "'false'" ?>);
        copy.setAttribute('data-card-edit', card.id);
        copy.setAttribute('role', 'textbox');
        copy.setAttribute('aria-label', 'Text beside image');
        if (card.content.html) copy.innerHTML = card.content.html;
        else if (card.content.text) copy.textContent = card.content.text;
        copy.addEventListener('mousedown', function (event) { event.stopPropagation(); });
        copy.addEventListener('focus', function () { editing = copy; });
        copy.addEventListener('input', function () {
            card.content.html = copy.innerHTML;
            card.content.text = copy.innerText || '';
            cardLoading = true;
            document.getElementById('csCardText').value = card.content.text;
            cardLoading = false;
            window.csSyncBlocks();
            clearTimeout(copy._preview);
            copy._preview = setTimeout(refresh, 300);
        });
        var textCol = document.createElement('div');
        textCol.className = 'cs-pair-copy-wrap';
        textCol.style.flex = horizontal ? ('1 1 ' + (100 - split) + '%') : '1 1 auto';
        textCol.style.minWidth = '0';
        if (card.content.heading) {
            var heading = document.createElement('strong');
            heading.className = 'cs-live-heading';
            heading.textContent = card.content.heading;
            heading.style.display = 'block';
            heading.style.marginBottom = '6px';
            textCol.appendChild(heading);
        }
        textCol.appendChild(copy);
        if (card.content.button && card.content.button_url) {
            var button = document.createElement('div');
            button.className = 'cs-ed-note cs-live-button';
            button.textContent = card.content.button;
            textCol.appendChild(button);
        }
        pair.appendChild(layout === 'image_right' || layout === 'text_top' ? textCol : media);
        pair.appendChild(layout === 'image_right' || layout === 'text_top' ? media : textCol);
        if (card.id === cardSelected) editing = copy;
        return pair;
    }
    function buildCallout(card) {
        var look = card.appearance || {};
        var wrap = document.createElement('div');
        wrap.className = 'cs-call-body';
        var icon = document.createElement('span');
        icon.className = 'cs-call-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = card.content.icon === 'clock' ? '\u23F1' : (card.content.icon === 'info' ? '\u2139' : '');
        icon.hidden = !card.content.icon || card.content.icon === 'none';
        icon.style.color = look.heading_color || '#111827';
        var main = document.createElement('div');
        main.className = 'cs-call-main';
        var heading = document.createElement('div');
        heading.className = 'cs-call-heading';
        heading.setAttribute('contenteditable', <?= $canManage ? "'true'" : "'false'" ?>);
        heading.setAttribute('data-card-edit', card.id);
        heading.setAttribute('role', 'textbox');
        heading.setAttribute('aria-label', 'Callout heading');
        heading.textContent = card.content.heading || '';
        heading.style.color = look.heading_color || '#111827';
        var text = document.createElement('div');
        text.className = 'cs-call-text';
        text.setAttribute('contenteditable', <?= $canManage ? "'true'" : "'false'" ?>);
        text.setAttribute('data-card-edit', card.id);
        text.setAttribute('role', 'textbox');
        text.setAttribute('aria-multiline', 'true');
        text.setAttribute('aria-label', 'Callout description');
        if (card.content.html && card.content.html.replace(/<[^>]+>/g, '').replace(/\u00a0/g, ' ').trim()) text.innerHTML = card.content.html;
        else text.textContent = card.content.text || '';
        text.style.color = look.text_color || '#374151';
        function plain(node) { return (node.innerText || '').replace(/\u00a0/g, ' '); }
        function refreshHint() {
            heading.classList.toggle('cs-call-hint', !plain(heading).trim() && !plain(text).trim());
        }
        function syncCallout(source) {
            card.content.heading = plain(heading).replace(/\n/g, ' ').replace(/^\s+|\s+$/g, '').slice(0, 180);
            card.content.text = plain(text).slice(0, 4000);
            card.content.html = text.innerHTML;
            cardLoading = true;
            if (source !== 'heading') document.getElementById('csCardHeading').value = card.content.heading;
            if (source !== 'text') document.getElementById('csCardText').value = card.content.text;
            cardLoading = false;
            refreshHint();
            window.csSyncBlocks();
            clearTimeout(wrap._preview);
            wrap._preview = setTimeout(refresh, 300);
            mark();
        }
        heading.addEventListener('mousedown', function (event) { event.stopPropagation(); });
        text.addEventListener('mousedown', function (event) { event.stopPropagation(); });
        heading.addEventListener('focus', function () { editing = heading; });
        text.addEventListener('focus', function () { editing = text; });
        heading.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') { event.preventDefault(); text.focus(); }
        });
        heading.addEventListener('paste', function (event) {
            event.preventDefault();
            var pasted = (event.clipboardData || window.clipboardData).getData('text/plain') || '';
            document.execCommand('insertText', false, pasted.replace(/\s+/g, ' '));
        });
        text.addEventListener('paste', function (event) {
            var data = event.clipboardData || window.clipboardData;
            var html = data.getData('text/html');
            if (!html) return;
            event.preventDefault();
            var clean = html.replace(/<script[\s\S]*?<\/script>/gi, '').replace(/\son\w+=("[^"]*"|'[^']*')/gi, '').replace(/javascript:/gi, '');
            document.execCommand('insertHTML', false, clean);
        });
        heading.addEventListener('input', function () { syncCallout('canvas'); });
        text.addEventListener('input', function () { syncCallout('canvas'); });
        main.appendChild(heading);
        main.appendChild(text);
        wrap.appendChild(icon);
        wrap.appendChild(main);
        refreshHint();
        if (card.id === cardSelected) editing = text;
        return wrap;
    }
    function syncEditing() {
        if (!editing || !editing.getAttribute || !editing.getAttribute('data-card-edit')) return;
        var editId = editing.getAttribute('data-card-edit');
        var card = cardState.blocks.filter(function (item) { return item.id === editId; })[0];
        if (!card) return;
        if (card.type === 'image_text' && editing.classList.contains('cs-pair-copy')) {
            card.content.html = editing.innerHTML;
            card.content.text = editing.innerText || '';
        } else if (card.type === 'callout' && editing.classList.contains('cs-call-text')) {
            card.content.html = editing.innerHTML;
            card.content.text = editing.innerText || '';
            cardLoading = true;
            document.getElementById('csCardText').value = card.content.text;
            cardLoading = false;
        } else if (card.type === 'callout' && editing.classList.contains('cs-call-heading')) {
            card.content.heading = (editing.innerText || '').replace(/\n/g, ' ').replace(/^\s+|\s+$/g, '').slice(0, 180);
            cardLoading = true;
            document.getElementById('csCardHeading').value = card.content.heading;
            cardLoading = false;
        } else {
            return;
        }
        window.csSyncBlocks();
    }
    function moveCard(id, dir) {
        var index = cardState.blocks.findIndex(function (card) { return card.id === id; });
        var next = index + dir;
        if (index < 0 || next < 0 || next >= cardState.blocks.length) return;
        var item = cardState.blocks.splice(index, 1)[0];
        cardState.blocks.splice(next, 0, item);
        renderCards(); mark(); refresh();
    }
    document.getElementById('csBlockList').addEventListener('click', function (event) {
        var pick = event.target.getAttribute('data-pick');
        var uploadId = event.target.getAttribute('data-upload');
        if (pick || uploadId) {
            cardSelected = pick || uploadId;
            loadCard(selectedCard());
            renderCards();
            if (pick) openLibrary();
            else upload('card');
            return;
        }
        var up = event.target.getAttribute('data-up');
        var down = event.target.getAttribute('data-down');
        var copy = event.target.getAttribute('data-copy');
        var del = event.target.getAttribute('data-del');
        if (up) moveCard(up, -1);
        if (down) moveCard(down, 1);
        if (copy) {
            var source = cardState.blocks.filter(function (card) { return card.id === copy; })[0];
            if (!source) return;
            if ((source.type === 'image_only' || source.type === 'image_text' || source.type === 'callout') && cardImageCount() >= 10) { window.alert('This template can contain up to 10 content cards.'); return; }
            var clone = JSON.parse(JSON.stringify(source));
            clone.id = cardId();
            cardState.blocks.splice(cardState.blocks.findIndex(function (card) { return card.id === copy; }) + 1, 0, clone);
            cardSelected = clone.id;
            loadCard(clone); renderCards(); mark(); refresh();
        }
        if (del) {
            var lastCard = cardState.blocks.length === 1;
            var doomed = cardState.blocks.filter(function (card) { return card.id === del; })[0];
            var prompt = lastCard && doomed && doomed.type === 'text' && doomed.content && doomed.content.html
                ? 'Delete this card? The message stays in the email body.'
                : (lastCard ? 'Delete the last card and return to the original email message?' : 'Delete this card?');
            if (!window.confirm(prompt)) return;
            if (lastCard && doomed && doomed.type === 'text' && doomed.content && doomed.content.html) {
                canvas.innerHTML = doomed.content.html;
                canvas.removeAttribute('data-card');
            }
            cardState.blocks = cardState.blocks.filter(function (card) { return card.id !== del; });
            if (!cardState.blocks.length) {
                cardSelected = '';
            } else if (cardSelected === del) {
                cardSelected = cardState.blocks[0].id;
                loadCard(cardState.blocks[0]);
            }
            renderCards(); mark(); refresh();
        }
    });
    function addCard(type) {
        if ((type === 'image_only' || type === 'image_text' || type === 'callout') && cardImageCount() >= 10) { window.alert('This template can contain up to 10 content cards.'); return null; }
        if (!cardState.blocks.length && canvas.innerHTML.trim()) {
            var text = blankCard('text');
            text.content.html = canvas.innerHTML;
            cardState.blocks.push(text);
            if (type === 'text') {
                cardSelected = text.id;
                loadCard(text); renderCards(); mark(); refresh();
                return text;
            }
        }
        var card = blankCard(type);
        cardState.blocks.push(card);
        cardSelected = card.id;
        loadCard(card); renderCards(); mark(); refresh();
        return card;
    }
    document.getElementById('csAddBlock').addEventListener('click', openTypePicker);
    function openTypePicker() {
        document.getElementById('csTypeModal').classList.add('open');
    }
    document.getElementById('csTypeModal').addEventListener('click', function (event) {
        var type = event.target.closest('[data-new]');
        if (!type) return;
        document.getElementById('csTypeModal').classList.remove('open');
        addCard(type.getAttribute('data-new'));
    });
    document.getElementById('csCardSelect').addEventListener('change', function () {
        cardSelected = this.value;
        loadCard(selectedCard());
        renderCards();
    });
    ['csCardStyle','csCardWidth','csCardWidthUnit','csCardHeightMode','csCardHeight','csCardFit','csCardAlign','csCardRadius','csCardBg','csCardBgHex','csCardBorder','csCardBorderWidth','csCardPad','csCardGap','csCardLayout','csCardSplit','csCardColumnGap','csCardIcon','csCardHeading','csCardText','csCardButton','csCardButtonUrl','csCardAlt','csCardLink','csCardCaption','csCardCaptionOn'].forEach(function (id) {
        var node = document.getElementById(id);
        if (!node) return;
        node.addEventListener('input', function () {
            if (id === 'csCardBg') document.getElementById('csCardBgHex').value = node.value;
            if (id === 'csCardBgHex' && /^#[0-9a-fA-F]{6}$/.test(node.value)) document.getElementById('csCardBg').value = node.value;
            if (id === 'csCardRadius') document.getElementById('csCardRadiusLabel').textContent = node.value + ' px';
            if (id === 'csCardWidth' || id === 'csCardWidthUnit') {
                var widthInput = document.getElementById('csCardWidth');
                var widthUnit = document.getElementById('csCardWidthUnit').value;
                widthInput.max = widthUnit === '%' ? 100 : 600;
                var widthValue = parseInt(widthInput.value, 10) || 0;
                if (widthUnit === '%' && widthValue > 100) widthInput.value = 100;
                if (widthUnit === 'px' && widthValue > 600) widthInput.value = 600;
            }
            if (id === 'csCardStyle') {
                var presets = {minimal:{background:'#ffffff',border:'#e5e7eb',width:'1',radius:'8',pad:'8'}, soft:{background:'#fff7ed',border:'#ffedd5',width:'1',radius:'12',pad:'16'}, elevated:{background:'#ffffff',border:'#e5e7eb',width:'1',radius:'12',pad:'16'}, editorial:{background:'#f8fafc',border:'#e2e8f0',width:'0',radius:'0',pad:'0'}};
                var preset = presets[node.value];
                if (preset) {
                    document.getElementById('csCardBg').value = preset.background;
                    document.getElementById('csCardBgHex').value = preset.background;
                    document.getElementById('csCardBorder').value = preset.border;
                    document.getElementById('csCardBorderWidth').value = preset.width;
                    document.getElementById('csCardRadius').value = preset.radius;
                    document.getElementById('csCardRadiusLabel').textContent = preset.radius + ' px';
                    document.getElementById('csCardPad').value = preset.pad;
                }
            }
            if (id === 'csCardLayout') syncLayoutFields();
            if (id === 'csCardButtonUrl' || id === 'csCardLink') {
                var linkOk = safeCardLink(node.value);
                var linkWarn = document.getElementById(id === 'csCardButtonUrl' ? 'csButtonUrlWarn' : 'csImageLinkWarn');
                if (linkWarn) linkWarn.hidden = linkOk;
                if (!linkOk) return;
            }
            writeCard();
            var active = selectedCard();
            if (active && active.appearance.fit === 'cover' && active.asset_id && active.appearance.image_height !== 'auto') {
                var coverKey = active.asset_id + ':' + active.appearance.image_width + ':' + active.appearance.image_height;
                if (active._coverKey !== coverKey) { active._coverKey = coverKey; buildCover(active); }
            }
            mark(); refreshSoon();
        });
    });
    document.getElementById('csApplyScope').addEventListener('change', function () {
        document.getElementById('csApplyAll').hidden = this.value !== 'all';
        document.getElementById('csSaveDefault').hidden = this.value !== 'defaults';
    });
    document.getElementById('csApplyAll').addEventListener('click', function () {
        if (!window.confirm('Apply the current appearance to every card? Text, images and links stay unchanged.')) return;
        var look = readAppearance();
        cardState.blocks.forEach(function (card) { card.appearance = JSON.parse(JSON.stringify(look)); });
        renderCards(); mark(); refresh();
    });
    document.getElementById('csSaveDefault').addEventListener('click', function () {
        cardState.defaults = readAppearance();
        mark();
        window.alert('New cards will use this appearance. Existing cards were not changed.');
    });
    document.getElementById('csSwatches').addEventListener('click', function (event) {
        var color = event.target.getAttribute('data-color');
        if (!color) return;
        document.getElementById('csCardBg').value = color;
        document.getElementById('csCardBgHex').value = color;
        writeCard(); mark(); refreshSoon();
    });
    function buildCover(card) {
        var img = new Image();
        img.onload = function () {
            var board = document.createElement('canvas');
            var height = parseInt(card.appearance.image_height, 10) || 180;
            var width = String(card.appearance.image_width).indexOf('px') !== -1 ? parseInt(card.appearance.image_width, 10) : 560;
            board.width = Math.max(20, width);
            board.height = Math.max(20, height);
            var scale = Math.max(board.width / img.width, board.height / img.height);
            var drawW = img.width * scale, drawH = img.height * scale;
            board.getContext('2d').drawImage(img, (board.width - drawW) / 2, (board.height - drawH) / 2, drawW, drawH);
            board.toBlob(function (blob) {
                if (!blob) return;
                window.csCoverFor = card.id;
                sendFile(new File([blob], 'cover.jpg', {type:'image/jpeg'}), 'image');
            }, 'image/jpeg', 0.9);
        };
        img.src = <?= json_encode(site_url('customer-support/email/templates/assets/')) ?> + card.asset_id;
    }
    function imageCardSelected() {
        var card = selectedCard();
        return card && (card.type === 'image_only' || card.type === 'image_text');
    }
    function openLibrary() {
        if (!imageCardSelected()) { document.getElementById('csUploadChoice').classList.add('open'); return; }
        var grid = document.getElementById('csLibraryGrid');
        grid.innerHTML = '';
        var thumbs = document.querySelectorAll('#csThumbs [data-id]');
        document.getElementById('csLibraryEmpty').hidden = thumbs.length > 0;
        thumbs.forEach(function (thumb) {
            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('data-asset', thumb.getAttribute('data-id'));
            var img = document.createElement('img');
            img.alt = '';
            img.src = thumb.getAttribute('data-insert');
            button.appendChild(img);
            grid.appendChild(button);
        });
        document.getElementById('csLibraryModal').classList.add('open');
    }
    document.getElementById('csLibraryGrid').addEventListener('click', function (event) {
        var button = event.target.closest('[data-asset]');
        if (!button) return;
        var card = selectedCard();
        if (!card) return;
        card.asset_id = parseInt(button.getAttribute('data-asset'), 10) || 0;
        card.cover_asset_id = 0;
        document.getElementById('csLibraryModal').classList.remove('open');
        renderCards(); mark(); refresh();
    });
    document.getElementById('csCardPick').addEventListener('click', openLibrary);
    document.getElementById('csCardUpload').addEventListener('click', function () {
        if (!imageCardSelected()) { document.getElementById('csUploadChoice').classList.add('open'); return; }
        upload('card');
    });
    document.getElementById('csCardRemove').addEventListener('click', function () {
        var card = selectedCard();
        if (!imageCardSelected()) return;
        card.asset_id = 0;
        card.cover_asset_id = 0;
        renderCards(); mark(); refresh();
    });
    document.getElementById('csChooseImageOnly').addEventListener('click', function () {
        document.getElementById('csUploadChoice').classList.remove('open');
        if (addCard('image_only')) upload('card');
    });
    document.getElementById('csChooseImageText').addEventListener('click', function () {
        document.getElementById('csUploadChoice').classList.remove('open');
        if (addCard('image_text')) upload('card');
    });
    document.getElementById('csChooseLibrary').addEventListener('click', function () {
        document.getElementById('csUploadChoice').classList.remove('open');
        upload('library');
    });
    window.csAssignCardImage = function (data) {
        addThumb(data);
        var card = selectedCard();
        if (!card || (card.type !== 'image_only' && card.type !== 'image_text')) return;
        card.asset_id = data.id;
        card.cover_asset_id = 0;
        renderCards(); mark(); refresh();
    };
    var dragId = '';
    document.getElementById('csBlockList').addEventListener('dragstart', function (event) {
        if (!event.target.closest('.cs-block-handle')) { event.preventDefault(); return; }
        var row = event.target.closest('[data-id]');
        dragId = row ? row.getAttribute('data-id') : '';
    });
    document.getElementById('csBlockList').addEventListener('dragover', function (event) { event.preventDefault(); });
    document.getElementById('csBlockList').addEventListener('drop', function (event) {
        var row = event.target.closest('[data-id]');
        if (!dragId || !row) return;
        var target = row.getAttribute('data-id');
        if (target === dragId) return;
        var moving = cardState.blocks.filter(function (card) { return card.id === dragId; })[0];
        cardState.blocks = cardState.blocks.filter(function (card) { return card.id !== dragId; });
        var index = cardState.blocks.findIndex(function (card) { return card.id === target; });
        cardState.blocks.splice(index, 0, moving);
        dragId = '';
        renderCards(); mark(); refresh();
    });
    window.csSyncBlocks = function () {
        var liveId = canvas.getAttribute('data-card');
        if (liveId) {
            var live = cardState.blocks.filter(function (item) { return item.id === liveId; })[0];
            if (live && live.type === 'text') live.content.html = canvas.innerHTML;
        }
        document.querySelectorAll('#csBlockList > [data-id]').forEach(function (row) {
            var card = cardState.blocks.filter(function (item) { return item.id === row.getAttribute('data-id'); })[0];
            if (!card || card.type !== 'callout') return;
            var heading = row.querySelector('.cs-call-heading');
            var text = row.querySelector('.cs-call-text');
            if (heading) card.content.heading = (heading.innerText || '').replace(/\n/g, ' ').replace(/^\s+|\s+$/g, '').slice(0, 180);
            if (text) {
                card.content.html = text.innerHTML;
                card.content.text = (text.innerText || '').slice(0, 4000);
            }
        });
        document.getElementById('csBlocksJson').value = JSON.stringify({blocks: cardState.blocks, defaults: cardState.defaults || {}});
    };
    window.csBlockBody = function () {
        if (!cardState.blocks.length) return canvas.innerHTML;
        return cardState.blocks.filter(function (card) { return card.type === 'text'; }).map(function (card) { return card.content.html || ''; }).join('');
    };
    canvas.addEventListener('input', function () {
        var card = selectedCard();
        if (card && card.type === 'text') { card.content.html = canvas.innerHTML; window.csSyncBlocks(); }
    });
    if (!window.csEdAwait && cardState.blocks.length) loadCard(selectedCard());
    if (!window.csEdAwait) renderCards();
    (function () {
        function hexOk(value) { return /^#[0-9a-fA-F]{6}$/.test(value); }
        function luminance(hex) {
            var n = parseInt(hex.slice(1), 16);
            return ((0.2126 * ((n >> 16) & 255)) + (0.7152 * ((n >> 8) & 255)) + (0.0722 * (n & 255))) / 255;
        }
        function markSwatch(kind, value) {
            document.querySelectorAll('[data-email-swatch="' + kind + '"] button').forEach(function (button) {
                button.classList.toggle('on', button.getAttribute('data-color').toLowerCase() === value.toLowerCase());
            });
        }
        function paintEmailBackgrounds() {
            var outer = document.getElementById('csOuterBgValue').value;
            var email = document.getElementById('csEmailBgValue').value;
            if (hexOk(outer)) {
                document.getElementById('csOuterBg').value = outer;
                document.getElementById('csMailOuter').style.background = outer;
                markSwatch('outer', outer);
            }
            if (hexOk(email)) {
                document.getElementById('csEmailBg').value = email;
                document.getElementById('csMail').style.background = email;
                markSwatch('email', email);
                document.getElementById('csEmailBgWarn').hidden = luminance(email) >= 0.45;
            }
        }
        function setEmailColor(kind, value) {
            if (!hexOk(value)) return;
            var hex = document.getElementById(kind === 'outer' ? 'csOuterBgHex' : 'csEmailBgHex');
            var stored = document.getElementById(kind === 'outer' ? 'csOuterBgValue' : 'csEmailBgValue');
            var picker = document.getElementById(kind === 'outer' ? 'csOuterBg' : 'csEmailBg');
            hex.value = value;
            stored.value = value;
            picker.value = value;
            paintEmailBackgrounds();
            mark();
            refreshSoon();
        }
        document.getElementById('csOuterBg').addEventListener('input', function () { setEmailColor('outer', this.value); });
        document.getElementById('csEmailBg').addEventListener('input', function () { setEmailColor('email', this.value); });
        document.getElementById('csOuterBgHex').addEventListener('input', function () { if (hexOk(this.value)) setEmailColor('outer', this.value); });
        document.getElementById('csEmailBgHex').addEventListener('input', function () { if (hexOk(this.value)) setEmailColor('email', this.value); });
        document.getElementById('csOuterBgHex').addEventListener('change', function () { if (!hexOk(this.value)) this.value = document.getElementById('csOuterBg').value; });
        document.getElementById('csEmailBgHex').addEventListener('change', function () { if (!hexOk(this.value)) this.value = document.getElementById('csEmailBg').value; });
        document.getElementById('csOuterBgReset').addEventListener('click', function () { setEmailColor('outer', '#F3F4F6'); });
        document.getElementById('csEmailBgReset').addEventListener('click', function () { setEmailColor('email', '#FFFFFF'); });
        document.querySelectorAll('[data-email-swatch]').forEach(function (group) {
            group.addEventListener('click', function (event) {
                var color = event.target.getAttribute('data-color');
                if (!color) return;
                setEmailColor(group.getAttribute('data-email-swatch'), color);
            });
        });
        paintEmailBackgrounds();
    })();
    function csApplyEditor(studio) {
        var template = studio && studio.template ? studio.template : null;
        var record = document.getElementById('csEdRecordId');
        if (record) record.value = template && template.id ? String(template.id) : '0';
        var name = document.getElementById('csEdName');
        if (name && template && template.name) name.value = template.name;
        var subject = document.getElementById('csEdSubject');
        if (subject && template && template.subject) subject.value = template.subject;
        var eventSelect = document.getElementById('csEdEvent');
        if (eventSelect && template && template.event_key) eventSelect.value = template.event_key;
        var status = document.getElementById('csStatus');
        var active = template && template.status === 'published';
        if (status) status.value = active ? 'published' : 'draft';
        var activeButton = document.getElementById('csActive');
        if (activeButton) activeButton.classList.toggle('on', active);
        var assets = studio.assets || [];
        var assetIds = document.getElementById('csAssetIds');
        if (assetIds) assetIds.value = assets.map(function (asset) { return asset.id; }).join(',');
        imageLibrary = studio.imageLibrary || [];
        if (typeof renderImagePanels === 'function') renderImagePanels();
        var layout = {show_header: 1, show_footer: 1};
        if (template && template.layout_json) {
            try {
                var decoded = JSON.parse(template.layout_json);
                if (decoded && typeof decoded === 'object') {
                    Object.keys(decoded).forEach(function (key) { layout[key] = decoded[key]; });
                }
            } catch (e) {}
        }
        cardState.blocks = layout.content_blocks && layout.content_blocks.length ? layout.content_blocks : [];
        cardState.defaults = layout.new_card_defaults || {};
        cardSelected = cardState.blocks.length ? cardState.blocks[0].id : '';
        if (template && template.body_html && String(template.body_html).trim() !== '') canvas.innerHTML = template.body_html;
        function setValue(id, value) {
            var node = document.getElementById(id);
            if (node && value != null && value !== '') node.value = value;
        }
        setValue('csHeaderTitle', template && template.header_title ? template.header_title : '');
        setValue('csAccent', template && template.accent_color ? template.accent_color : '');
        setValue('csAccentText', template && template.accent_color ? template.accent_color : '');
        setValue('csButton', template && template.button_color ? template.button_color : '');
        setValue('csButtonText', template && template.button_color ? template.button_color : '');
        setValue('csFooter', template && template.footer_text != null ? template.footer_text : '');
        setValue('csLogoId', template && template.logo_asset_id ? template.logo_asset_id : '');
        setValue('csHeaderImageId', layout.header_image_asset_id || '');
        setValue('csFooterImageId', layout.footer_image_asset_id || '');
        if (layout.outer_background_color) {
            setValue('csOuterBg', layout.outer_background_color);
            setValue('csOuterBgValue', layout.outer_background_color);
            setValue('csOuterBgHex', layout.outer_background_color);
        }
        if (layout.email_background_color) {
            setValue('csEmailBg', layout.email_background_color);
            setValue('csEmailBgValue', layout.email_background_color);
            setValue('csEmailBgHex', layout.email_background_color);
        }
        var testBox = document.getElementById('csTestBox');
        if (testBox) {
            testBox.innerHTML = '';
            (studio.mailboxes || []).forEach(function (mailbox) {
                var option = document.createElement('option');
                option.value = mailbox.id;
                option.textContent = mailbox.display_name ? (mailbox.display_name + ' · ' + mailbox.email_address) : mailbox.email_address;
                if (Number(mailbox.is_default)) option.selected = true;
                testBox.appendChild(option);
            });
        }
        renderCards();
        if (cardState.blocks.length && typeof loadCard === 'function') loadCard(selectedCard());
        window.csSyncBlocks();
        filterAudience();
        syncChrome();
        refresh();
        window.csEdReady = true;
        var save = document.getElementById('csSave');
        if (save) save.disabled = false;
    }
    var editorForm = document.getElementById('csEdForm');
    if (editorForm && window.csEdAwait) {
        editorForm.addEventListener('submit', function (event) {
            if (!window.csEdReady || !document.getElementById('csEdRecordId').value) {
                event.preventDefault();
            }
        });
    }
    if (!window.csEdAwait) {
        window.csSyncBlocks();
        filterAudience(); syncChrome(); refresh();
    } else {
        var editorNote = document.createElement('p');
        editorNote.className = 'cs-ed-note';
        editorNote.id = 'csEdLoadNote';
        editorNote.textContent = 'Loading template...';
        var editorHead = document.querySelector('.cs-ed-head');
        if (editorHead) editorHead.parentNode.insertBefore(editorNote, editorHead);
        fetch(<?= json_encode($csEdJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
            .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
            .then(function (result) {
                var note = document.getElementById('csEdLoadNote');
                if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                    if (note) note.textContent = (result.body && result.body.message) ? result.body.message : 'Unable to load this email template.';
                    return;
                }
                if (note) note.parentNode.removeChild(note);
                csApplyEditor(result.body.data);
            })
            .catch(function () {
                var note = document.getElementById('csEdLoadNote');
                if (note) note.textContent = 'Unable to load this email template.';
            });
    }
})();
</script>
