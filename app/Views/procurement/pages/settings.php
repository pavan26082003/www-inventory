<?php include __DIR__ . '/_helpers.php'; ?> 

<?php
$settings = isset($company_settings) && is_array($company_settings) ? $company_settings : array();

if (!function_exists('ps_safe')) {
    function ps_safe($value)
    {
        if (function_exists('proc_safe')) {
            return proc_safe($value);
        }
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ps_checked')) {
    function ps_checked($settings, $key, $default = 0)
    {
        $value = isset($settings[$key]) ? (int)$settings[$key] : (int)$default;
        return $value === 1 ? ' checked' : '';
    }
}

$brandId = isset($settings['brand_id']) ? (int)$settings['brand_id'] : (isset($procurement_user['brand_id']) ? (int)$procurement_user['brand_id'] : 1);
$companyName = isset($settings['company_name']) && trim((string)$settings['company_name']) !== '' ? $settings['company_name'] : 'Procurement';
$publicBaseUrl = isset($settings['public_base_url']) ? $settings['public_base_url'] : '';
$buyerName = isset($procurement_user['full_name']) && $procurement_user['full_name'] !== '' ? $procurement_user['full_name'] : (isset($procurement_user['email']) ? $procurement_user['email'] : 'Procurement');
$moduleSubscriptions = isset($module_subscriptions) && is_array($module_subscriptions) ? $module_subscriptions : array();
$integrationCapabilities = isset($integration_capabilities) && is_array($integration_capabilities) ? $integration_capabilities : array();
$hasInventory = !empty($has_inventory);
$hasFinance = !empty($has_finance);
if (isset($integrationCapabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integrationCapabilities['inventory']['use_erp_bridge']);
}
if (isset($integrationCapabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integrationCapabilities['finance']['use_erp_bridge']);
}
?>

<style>
.ps-page,
.ps-page * {
    box-sizing: border-box;
}

.ps-page {
    --ps-card: var(--card, #ffffff);
    --ps-bg: var(--bg, #f6f8fb);
    --ps-text: var(--text, #0f172a);
    --ps-muted: var(--muted, #64748b);
    --ps-line: var(--line, #e2e8f0);
    --ps-brand: var(--brand, #5f27cd);
    --ps-green: var(--green, #16a34a);
    --ps-red: var(--red, #dc2626);
    --ps-soft: color-mix(in srgb, var(--ps-card) 94%, var(--ps-bg));
    --ps-softer: color-mix(in srgb, var(--ps-card) 88%, var(--ps-bg));
    --ps-focus: color-mix(in srgb, var(--ps-brand) 16%, transparent);
    width: 100%;
    max-width: 1440px;
    min-width: 0;
    margin: 0 auto;
    display: grid;
    gap: 12px;
    color: var(--ps-text);
    overflow-x: hidden;
    padding-bottom: 8px;
}

.ps-hero {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 12px;
    min-width: 0;
    border: 1px solid var(--ps-line);
    border-radius: 8px;
    background: var(--ps-card);
    padding: 13px 14px;
    box-shadow: var(--shadow, 0 8px 24px rgba(15, 23, 42, .045));
}

.ps-eyebrow {
    display: inline-flex;
    color: var(--ps-brand);
    font-size: 10px;
    font-weight: 600;
    letter-spacing: .08em;
    text-transform: uppercase;
}

.ps-hero h2 {
    margin: 5px 0 0;
    color: var(--ps-text);
    font-size: clamp(18px, 1.5vw, 22px);
    line-height: 1.16;
    font-weight: 650;
    letter-spacing: -.02em;
    overflow-wrap: anywhere;
}

.ps-hero p {
    margin: 5px 0 0;
    max-width: 760px;
    color: var(--ps-muted);
    font-size: 12px;
    line-height: 1.45;
    font-weight: 400;
    overflow-wrap: anywhere;
}

.ps-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 28px;
    border: 1px solid color-mix(in srgb, var(--ps-brand) 22%, var(--ps-line));
    border-radius: 6px;
    background: color-mix(in srgb, var(--ps-brand) 7%, var(--ps-card));
    color: var(--ps-brand);
    padding: 6px 10px;
    font-size: 11px;
    line-height: 1.2;
    font-weight: 600;
    white-space: nowrap;
}

.ps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px;
}

.ps-card-lite {
    border: 1px solid var(--ps-line);
    border-radius: 8px;
    background: var(--ps-soft);
    padding: 10px 12px;
    display: grid;
    gap: 4px;
}

.ps-card-lite strong {
    font-size: 12px;
}

.ps-card-lite span {
    font-size: 13px;
    font-weight: 600;
}

.ps-card-lite small {
    color: var(--ps-muted);
    font-size: 11px;
}

.ps-note {
    margin-top: 10px;
    font-size: 12px;
    color: var(--ps-muted);
}

.ps-shell {
    display: grid;
    grid-template-columns: 230px minmax(0, 1fr);
    gap: 12px;
    align-items: start;
    min-width: 0;
}

.ps-sidebar {
    position: sticky;
    top: 12px;
    display: grid;
    gap: 6px;
    min-width: 0;
    border: 1px solid var(--ps-line);
    border-radius: 8px;
    background: var(--ps-card);
    padding: 8px;
    box-shadow: var(--shadow, 0 8px 24px rgba(15, 23, 42, .045));
}

.ps-tab {
    width: 100%;
    min-height: 38px;
    border: 1px solid transparent;
    border-radius: 6px;
    background: transparent;
    color: var(--ps-muted);
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 7px 9px;
    cursor: pointer;
    font-size: 12px;
    line-height: 1.2;
    font-weight: 500;
    text-align: left;
    transition: background .15s ease, border-color .15s ease, color .15s ease;
}

.ps-tab span {
    flex: 0 0 auto;
    width: 22px;
    height: 22px;
    border-radius: 6px;
    display: grid;
    place-items: center;
    background: var(--ps-soft);
    border: 1px solid var(--ps-line);
    color: var(--ps-muted);
    font-size: 10.5px;
    font-weight: 600;
}

.ps-tab:hover {
    background: color-mix(in srgb, var(--ps-brand) 5%, var(--ps-card));
    border-color: color-mix(in srgb, var(--ps-brand) 14%, var(--ps-line));
    color: var(--ps-text);
}

.ps-tab.active {
    background: color-mix(in srgb, var(--ps-brand) 9%, var(--ps-card));
    border-color: color-mix(in srgb, var(--ps-brand) 22%, var(--ps-line));
    color: var(--ps-brand);
}

.ps-tab.active span {
    color: var(--ps-brand);
    border-color: color-mix(in srgb, var(--ps-brand) 26%, var(--ps-line));
    background: color-mix(in srgb, var(--ps-brand) 8%, var(--ps-card));
}

.ps-panel {
    min-width: 0;
    border: 1px solid var(--ps-line);
    border-radius: 8px;
    background: var(--ps-card);
    overflow: hidden;
    box-shadow: var(--shadow, 0 8px 24px rgba(15, 23, 42, .045));
}

.ps-panel-head {
    padding: 12px 14px;
    border-bottom: 1px solid var(--ps-line);
    background: var(--ps-card);
}

.ps-panel-head strong {
    display: block;
    color: var(--ps-text);
    font-size: 14px;
    line-height: 1.25;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.ps-panel-head span {
    display: block;
    margin-top: 3px;
    color: var(--ps-muted);
    font-size: 11.5px;
    line-height: 1.4;
    font-weight: 400;
    overflow-wrap: anywhere;
}

.ps-form {
    display: grid;
    gap: 0;
    min-width: 0;
}

.ps-tab-panel {
    display: none;
    padding: 14px;
    gap: 12px;
    min-width: 0;
    background: var(--ps-card);
}

.ps-tab-panel.active {
    display: grid;
}

.ps-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    min-width: 0;
}

.ps-field {
    display: grid;
    gap: 6px;
    min-width: 0;
}

.ps-field.full {
    grid-column: 1 / -1;
}

.ps-field label {
    color: var(--ps-muted);
    font-size: 10.5px;
    line-height: 1.2;
    font-weight: 600;
    letter-spacing: .035em;
    text-transform: uppercase;
    overflow-wrap: anywhere;
}

.ps-input,
.ps-textarea {
    width: 100%;
    min-width: 0;
    border: 1px solid var(--ps-line);
    border-radius: 6px;
    background: var(--ps-card);
    color: var(--ps-text);
    font: inherit;
    font-size: 12px;
    font-weight: 400;
    outline: none;
    transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
}

.ps-input {
    min-height: 36px;
    padding: 0 10px;
}

.ps-textarea {
    min-height: 90px;
    padding: 9px 10px;
    resize: vertical;
    line-height: 1.5;
}

.ps-input:focus,
.ps-textarea:focus {
    border-color: color-mix(in srgb, var(--ps-brand) 42%, var(--ps-line));
    box-shadow: 0 0 0 3px var(--ps-focus);
}

.ps-field small {
    color: var(--ps-muted) !important;
    font-size: 11px;
    line-height: 1.35;
    font-weight: 400;
}

.ps-switch-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    min-width: 0;
}

.ps-switch {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 10px;
    align-items: center;
    min-width: 0;
    border: 1px solid var(--ps-line);
    border-radius: 8px;
    background: var(--ps-soft);
    padding: 11px;
}

.ps-switch strong {
    display: block;
    color: var(--ps-text);
    font-size: 12.5px;
    line-height: 1.25;
    font-weight: 600;
    overflow-wrap: anywhere;
}

.ps-switch span span {
    display: block;
    margin-top: 3px;
    color: var(--ps-muted);
    font-size: 11px;
    line-height: 1.35;
    font-weight: 400;
    overflow-wrap: anywhere;
}

.ps-switch input {
    width: 40px;
    height: 22px;
    accent-color: var(--ps-brand);
    cursor: pointer;
}

.ps-account-card {
    display: grid;
    gap: 7px;
    min-width: 0;
    border: 1px solid var(--ps-line);
    border-radius: 8px;
    background: var(--ps-soft);
    padding: 11px;
}

.ps-account-card div {
    display: grid;
    grid-template-columns: 120px minmax(0, 1fr);
    gap: 10px;
    color: var(--ps-text);
    font-size: 12px;
    line-height: 1.35;
}

.ps-account-card span {
    color: var(--ps-muted);
    font-weight: 500;
}

.ps-account-card strong {
    font-weight: 600;
    overflow-wrap: anywhere;
}

.ps-actions {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    align-items: center;
    min-width: 0;
    border-top: 1px solid var(--ps-line);
    padding: 12px 14px;
    background: var(--ps-soft);
}

.ps-actions > div:last-child {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
    flex-wrap: wrap;
}

.ps-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 34px;
    border: 1px solid color-mix(in srgb, var(--ps-brand) 22%, var(--ps-line));
    border-radius: 6px;
    padding: 7px 11px;
    background: color-mix(in srgb, var(--ps-brand) 7%, var(--ps-card));
    color: var(--ps-brand);
    font-size: 11.5px;
    line-height: 1.2;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease, color .15s ease, transform .15s ease;
}

.ps-btn:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--ps-brand) 34%, var(--ps-line));
    background: color-mix(in srgb, var(--ps-brand) 10%, var(--ps-card));
}

.ps-btn.primary {
    background: var(--ps-brand);
    border-color: var(--ps-brand);
    color: #fff;
}

.ps-message {
    display: none;
    min-width: 0;
    max-width: 100%;
    border: 1px solid var(--ps-line);
    border-radius: 6px;
    padding: 9px 10px;
    font-size: 11.5px;
    line-height: 1.35;
    font-weight: 500;
    overflow-wrap: anywhere;
}

.ps-message.show {
    display: block;
}

.ps-message.ok {
    border-color: color-mix(in srgb, var(--ps-green) 30%, var(--ps-line));
    background: color-mix(in srgb, var(--ps-green) 8%, var(--ps-card));
    color: var(--ps-green);
}

.ps-message.err {
    border-color: color-mix(in srgb, var(--ps-red) 30%, var(--ps-line));
    background: color-mix(in srgb, var(--ps-red) 8%, var(--ps-card));
    color: var(--ps-red);
}

@media (max-width: 1080px) {
    .ps-shell {
        grid-template-columns: 1fr;
    }

    .ps-sidebar {
        position: static;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .ps-tab {
        justify-content: flex-start;
    }
}

@media (max-width: 760px) {
    .ps-page {
        gap: 10px;
    }

    .ps-hero,
    .ps-fields,
    .ps-switch-grid {
        grid-template-columns: 1fr;
    }

    .ps-badge {
        width: fit-content;
    }

    .ps-sidebar {
        grid-template-columns: 1fr;
    }

    .ps-panel-head,
    .ps-tab-panel,
    .ps-actions {
        padding-left: 10px;
        padding-right: 10px;
    }

    .ps-actions {
        align-items: stretch;
        flex-direction: column;
    }

    .ps-actions > div:last-child {
        justify-content: stretch;
    }

    .ps-actions .ps-btn {
        flex: 1;
    }

    .ps-account-card div {
        grid-template-columns: 1fr;
        gap: 3px;
    }
}
</style>

<div class="ps-page" data-settings-root>
    <section class="ps-hero">
        <div>
            <span class="ps-eyebrow">Procurement Settings</span>
            <h2>Settings</h2>
            <p><?= ps_safe($companyName); ?> · <?= ps_safe($buyerName); ?></p>
        </div>
        <div class="ps-badge">Brand ID <?= (int)$brandId; ?></div>
    </section>

    <section class="ps-shell">
        <aside class="ps-sidebar" aria-label="Settings sections">
            <button class="ps-tab active" type="button" data-settings-tab="account"><span>1</span>Account Settings</button>
            <button class="ps-tab" type="button" data-settings-tab="forms"><span>2</span>Email &amp; SMTP</button>
            <button class="ps-tab" type="button" data-settings-tab="notifications"><span>3</span>Notification Management</button>
            <button class="ps-tab" type="button" data-settings-tab="workflows"><span>4</span>Workflows</button>
        </aside>

        <div class="ps-panel">
            <div class="ps-panel-head">
                <strong id="psPanelTitle">Account Settings</strong>
                <span id="psPanelSub">Company identity and sender profile.</span>
            </div>

            <form class="ps-form" data-proc-settings-form>
                <?php if (function_exists('csrf_field')): ?>
                    <?= csrf_field(); ?>
                <?php endif; ?>

                <section class="ps-tab-panel active" data-settings-panel="account">
                    <div class="ps-account-card">
                        <div><span>Active Brand</span><strong><?= (int)$brandId; ?></strong></div>
                        <div><span>User</span><strong><?= ps_safe($buyerName); ?></strong></div>
                    </div>

                    <div class="ps-fields">
                        <div class="ps-field">
                            <label>Company Name *</label>
                            <input class="ps-input" name="company_name" value="<?= ps_safe($companyName); ?>" required>
                        </div>
                        <div class="ps-field">
                            <label>Legal Name</label>
                            <input class="ps-input" name="legal_name" value="<?= ps_safe(isset($settings['legal_name']) ? $settings['legal_name'] : ''); ?>">
                        </div>
                        <div class="ps-field">
                            <label>Company Email</label>
                            <input class="ps-input" type="email" name="company_email" value="<?= ps_safe(isset($settings['company_email']) ? $settings['company_email'] : ''); ?>">
                        </div>
                        <div class="ps-field">
                            <label>Currency</label>
                            <input class="ps-input" name="default_currency_code" value="<?= ps_safe(isset($settings['default_currency_code']) ? $settings['default_currency_code'] : 'INR'); ?>">
                        </div>
                    </div>
                </section>

                <section class="ps-tab-panel" data-settings-panel="forms">
                    <div class="ps-fields">
                        <div class="ps-field">
                            <label>Sender Name</label>
                            <input class="ps-input" name="procurement_email_from_name" value="<?= ps_safe(isset($settings['procurement_email_from_name']) ? $settings['procurement_email_from_name'] : $companyName); ?>">
                        </div>
                        <div class="ps-field">
                            <label>Sender Email</label>
                            <input class="ps-input" type="email" name="procurement_email_from" id="psSenderEmail" value="<?= ps_safe(isset($settings['procurement_email_from']) ? $settings['procurement_email_from'] : ''); ?>" placeholder="your-smtp-account@gmail.com">
                            <small style="display:block;margin-top:6px;color:var(--muted,#64748b);">Must be the same address as SMTP Username (auto-synced).</small>
                        </div>
                        <div class="ps-field full">
                            <label>SMTP Host</label>
                            <input class="ps-input" name="smtp_host" value="<?= ps_safe(isset($settings['smtp_host']) ? $settings['smtp_host'] : ''); ?>" placeholder="smtp.gmail.com">
                        </div>
                        <div class="ps-field">
                            <label>SMTP Port</label>
                            <input class="ps-input" type="number" min="1" name="smtp_port" value="<?= ps_safe(isset($settings['smtp_port']) ? $settings['smtp_port'] : 587); ?>">
                        </div>
                        <div class="ps-field">
                            <label>SMTP Encryption</label>
                            <?php $smtpCrypto = strtolower(trim((string)(isset($settings['smtp_crypto']) ? $settings['smtp_crypto'] : 'tls'))); ?>
                            <select class="ps-input" name="smtp_crypto">
                                <option value="tls"<?= $smtpCrypto === 'tls' ? ' selected' : ''; ?>>TLS (port 587)</option>
                                <option value="ssl"<?= $smtpCrypto === 'ssl' ? ' selected' : ''; ?>>SSL (port 465)</option>
                                <option value=""<?= $smtpCrypto === '' ? ' selected' : ''; ?>>None</option>
                            </select>
                        </div>
                        <div class="ps-field">
                            <label>SMTP Username</label>
                            <input class="ps-input" type="email" name="smtp_user" id="psSmtpUser" value="<?= ps_safe(isset($settings['smtp_user']) ? $settings['smtp_user'] : ''); ?>" placeholder="Same as Sender Email">
                        </div>
                        <div class="ps-field">
                            <label>SMTP Password</label>
                            <input class="ps-input" type="password" name="smtp_pass" value="" placeholder="Leave blank to keep current password" autocomplete="new-password">
                            <small style="display:block;margin-top:6px;color:var(--muted,#64748b);">For Gmail use a 16-character App Password. After a successful test, credentials are saved automatically for RFQ/PO emails.</small>
                        </div>
                        <div class="ps-field full">
                            <label>Send Test Email To</label>
                            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                                <input class="ps-input" type="email" name="test_email_to" id="psTestEmailTo" value="<?= ps_safe(isset($settings['company_email']) ? $settings['company_email'] : (isset($procurement_user['email']) ? $procurement_user['email'] : '')); ?>" placeholder="you@example.com" style="flex:1;min-width:220px;">
                                <button class="ps-btn" type="button" id="psTestEmailBtn">Send Test Email</button>
                            </div>
                        </div>
                        <div class="ps-field full">
                            <label>Public Base URL</label>
                            <input class="ps-input" name="public_base_url" value="<?= ps_safe($publicBaseUrl); ?>" placeholder="http://localhost/index.php">
                            <small style="display:block;margin-top:6px;color:var(--muted,#64748b);">Used in vendor Accept / portal links inside emails.</small>
                        </div>
                        <div class="ps-field">
                            <label>Default Quote Deadline Days</label>
                            <input class="ps-input" type="number" min="1" name="quotation_deadline_days" value="<?= ps_safe(isset($settings['quotation_deadline_days']) ? $settings['quotation_deadline_days'] : 15); ?>">
                        </div>
                        <div class="ps-field">
                            <label>Finance Target Module</label>
                            <input class="ps-input" name="finance_target_module" value="<?= ps_safe(isset($settings['finance_target_module']) ? $settings['finance_target_module'] : 'finance'); ?>">
                        </div>
                        <div class="ps-field full">
                            <label>Approval Category</label>
                            <input class="ps-input" name="finance_approval_category" value="<?= ps_safe(isset($settings['finance_approval_category']) ? $settings['finance_approval_category'] : 'purchase_approval'); ?>">
                        </div>
                        <div class="ps-field full">
                            <label>Default RFQ Terms</label>
                            <textarea class="ps-textarea" name="rfq_terms_default"><?= ps_safe(isset($settings['rfq_terms_default']) ? $settings['rfq_terms_default'] : ''); ?></textarea>
                        </div>
                        <div class="ps-field full">
                            <label>No Attachment Policy</label>
                            <textarea class="ps-textarea" name="no_attachment_policy"><?= ps_safe(isset($settings['no_attachment_policy']) ? $settings['no_attachment_policy'] : ''); ?></textarea>
                        </div>
                        <div class="ps-field full">
                            <label>Email Footer Note</label>
                            <textarea class="ps-textarea" name="email_footer_note"><?= ps_safe(isset($settings['email_footer_note']) ? $settings['email_footer_note'] : ''); ?></textarea>
                        </div>
                    </div>
                </section>

                <section class="ps-tab-panel" data-settings-panel="notifications">
                    <div class="ps-switch-grid">
                        <label class="ps-switch">
                            <span><strong>In-App Notifications</strong><span>Dashboard notification hub</span></span>
                            <input type="checkbox" name="notification_app_enabled" value="1"<?= ps_checked($settings, 'notification_app_enabled', 1); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>Email Notifications</strong><span>Procurement email channel</span></span>
                            <input type="checkbox" name="notification_email_enabled" value="1"<?= ps_checked($settings, 'notification_email_enabled', 1); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>Sound Alerts</strong><span>Browser alert sound</span></span>
                            <input type="checkbox" name="notification_sound_enabled" value="1"<?= ps_checked($settings, 'notification_sound_enabled', 0); ?>>
                        </label>
                        <?php if ($hasInventory): ?>
                        <label class="ps-switch">
                            <span><strong>Incoming Inventory Request</strong><span>New purchase request from Inventory</span></span>
                            <input type="checkbox" name="notify_inventory_incoming" value="1"<?= ps_checked($settings, 'notify_inventory_incoming', 1); ?>>
                        </label>
                        <?php endif; ?>
                        <label class="ps-switch">
                            <span><strong>RFQ Sent</strong><span>Outbound RFQ dispatch</span></span>
                            <input type="checkbox" name="notify_rfq_sent" value="1"<?= ps_checked($settings, 'notify_rfq_sent', 1); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>Quotation Received</strong><span>Vendor quotation submission</span></span>
                            <input type="checkbox" name="notify_quotation_received" value="1"<?= ps_checked($settings, 'notify_quotation_received', 1); ?>>
                        </label>
                        <?php if ($hasFinance): ?>
                        <label class="ps-switch">
                            <span><strong>Finance Handoff</strong><span>Selected quotation moved to Finance</span></span>
                            <input type="checkbox" name="notify_finance_handoff" value="1"<?= ps_checked($settings, 'notify_finance_handoff', 1); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>Finance Approval</strong><span>Finance software approved the request</span></span>
                            <input type="checkbox" name="notify_finance_approval" value="1"<?= ps_checked($settings, 'notify_finance_approval', 1); ?>>
                        </label>
                        <?php else: ?>
                        <label class="ps-switch">
                            <span><strong>Award Approved</strong><span>Quotation award approved inside Procurement</span></span>
                            <input type="checkbox" name="notify_finance_approval" value="1"<?= ps_checked($settings, 'notify_finance_approval', 1); ?>>
                        </label>
                        <?php endif; ?>
                        <label class="ps-switch">
                            <span><strong>Purchase Order Created</strong><span>Approved PO generation</span></span>
                            <input type="checkbox" name="notify_purchase_order_created" value="1"<?= ps_checked($settings, 'notify_purchase_order_created', 1); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>Vendor PO Response</strong><span>Vendor accepted or rejected PO</span></span>
                            <input type="checkbox" name="notify_vendor_response" value="1"<?= ps_checked($settings, 'notify_vendor_response', 1); ?>>
                        </label>
                        <?php if ($hasInventory): ?>
                        <label class="ps-switch">
                            <span><strong>PRN Received</strong><span>Purchase return note from Inventory</span></span>
                            <input type="checkbox" name="notify_prn_received" value="1"<?= ps_checked($settings, 'notify_prn_received', 1); ?>>
                        </label>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="ps-tab-panel" data-settings-panel="workflows">
                    <p class="muted" style="margin:0 0 12px;">Turn these on for your brand so Advance Payments and PRN Disputes work.</p>
                    <div class="ps-switch-grid">
                        <label class="ps-switch">
                            <span><strong>Advance Payments</strong><span>Proforma → pay advance → receipt → final invoice adjust</span></span>
                            <input type="checkbox" name="wf_advance_payment_enabled" value="1"<?= ps_checked($settings, 'wf_advance_payment_enabled', 0); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>PRN Disputes</strong><span>Handle vendor rejection of purchase returns</span></span>
                            <input type="checkbox" name="wf_prn_dispute_enabled" value="1"<?= ps_checked($settings, 'wf_prn_dispute_enabled', 0); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>RFQ Delivery Address</strong><span>Show warehouse ship-to address on vendor quotation</span></span>
                            <input type="checkbox" name="wf_rfq_address_enabled" value="1"<?= ps_checked($settings, 'wf_rfq_address_enabled', 1); ?>>
                        </label>
                        <label class="ps-switch">
                            <span><strong>New File Storage</strong><span>Use structured upload storage for procurement files</span></span>
                            <input type="checkbox" name="wf_new_file_storage_enabled" value="1"<?= ps_checked($settings, 'wf_new_file_storage_enabled', 0); ?>>
                        </label>
                    </div>
                </section>

                <div class="ps-actions">
                    <div class="ps-message" data-settings-msg></div>
                    <div>
                        <button class="ps-btn" type="button" data-proc-go-page="rfq">RFQ</button>
                        <button class="ps-btn primary" type="submit">Save Settings</button>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
(function () {
    var root = document.querySelector('[data-settings-root]');
    var form = document.querySelector('[data-proc-settings-form]');
    var msg = document.querySelector('[data-settings-msg]');
    var titles = {
        account: ['Account Settings', 'Company identity and sender profile.'],
        forms: ['Email & SMTP', 'Sender identity, SMTP delivery, and vendor email link base URL.'],
        notifications: ['Notification Management', 'Dashboard and email notification preferences.'],
        workflows: ['Workflows', 'Enable Advance Payments and PRN Disputes for this brand.'],
        integrations: ['ERP Integrations', 'How Procurement connects to Inventory, Finance, and external systems.']
    };

    function setTab(tab) {
        tab = titles[tab] ? tab : 'account';
        document.querySelectorAll('[data-settings-tab]').forEach(function (button) {
            button.classList.toggle('active', button.getAttribute('data-settings-tab') === tab);
        });
        document.querySelectorAll('[data-settings-panel]').forEach(function (panel) {
            panel.classList.toggle('active', panel.getAttribute('data-settings-panel') === tab);
        });
        var title = document.getElementById('psPanelTitle');
        var sub = document.getElementById('psPanelSub');
        if (title) title.textContent = titles[tab][0];
        if (sub) sub.textContent = titles[tab][1];
        window.__procSettingsTargetTab = '';
    }

    function showMessage(ok, text) {
        if (!msg) return;
        msg.className = 'ps-message show ' + (ok ? 'ok' : 'err');
        msg.textContent = text || (ok ? 'Saved.' : 'Unable to save.');
    }

    function settingsUrl(fallback) {
        var url = fallback || '';
        if (typeof window.procAuthUrl === 'function') {
            return window.procAuthUrl(url);
        }
        var q = (window.location && window.location.search) ? String(window.location.search).replace(/^\?/, '') : '';
        if (!q) return url;
        return url + (url.indexOf('?') >= 0 ? '&' : '?') + q;
    }

    function syncSmtpUserFromSender() {
        var sender = document.getElementById('psSenderEmail');
        var smtpUser = document.getElementById('psSmtpUser');
        if (!sender || !smtpUser) return;
        var from = String(sender.value || '').trim();
        if (from && !String(smtpUser.value || '').trim()) {
            smtpUser.value = from;
        }
    }

    if (root) {
        root.addEventListener('click', function (event) {
            var tab = event.target.closest('[data-settings-tab]');
            if (!tab) return;
            event.preventDefault();
            setTab(tab.getAttribute('data-settings-tab'));
        });
    }

    var senderInput = document.getElementById('psSenderEmail');
    if (senderInput) {
        senderInput.addEventListener('blur', syncSmtpUserFromSender);
        senderInput.addEventListener('change', syncSmtpUserFromSender);
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            syncSmtpUserFromSender();
            fetch(settingsUrl(window.PROC_SETTINGS_SAVE_URL || '<?= site_url('procurement/settings/save'); ?>'), {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                showMessage(!!json.success, json.message || '');
                if (json && json.success && json.data) {
                    var flags = [
                        'wf_advance_payment_enabled',
                        'wf_prn_dispute_enabled',
                        'wf_rfq_address_enabled',
                        'wf_new_file_storage_enabled',
                        'wf_delayed_delivery_enabled'
                    ];
                    flags.forEach(function (name) {
                        var el = form.querySelector('[name="' + name + '"]');
                        if (!el) return;
                        el.checked = !!(json.data[name] == 1 || json.data[name] === true || json.data[name] === '1');
                    });
                }
            })
            .catch(function () { showMessage(false, 'Unable to save settings.'); });
        });
    }

    var testBtn = document.getElementById('psTestEmailBtn');
    if (testBtn && form) {
        testBtn.addEventListener('click', function () {
            syncSmtpUserFromSender();
            var fd = new FormData(form);
            var to = document.getElementById('psTestEmailTo');
            if (to && to.value) {
                fd.set('test_email_to', to.value);
            }
            testBtn.disabled = true;
            fetch(settingsUrl(window.PROC_SETTINGS_TEST_EMAIL_URL || '<?= site_url('procurement/settings/test-email'); ?>'), {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                showMessage(!!json.success, json.message || '');
                if (json && json.success && json.smtp_saved) {
                    var pass = form.querySelector('[name="smtp_pass"]');
                    if (pass) {
                        pass.value = '';
                    }
                }
            })
            .catch(function () { showMessage(false, 'Unable to send test email.'); })
            .finally(function () { testBtn.disabled = false; });
        });
    }

    setTab(window.__procSettingsTargetTab || 'forms');
}());
</script>
