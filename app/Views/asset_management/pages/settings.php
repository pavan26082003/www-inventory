<?php
require_once __DIR__ . '/_helpers.php';
$isAdmin = empty($is_staff);
ams_page_header(
    'Administration',
    'Settings',
    'Configure workspace branding, personal notifications, and administrative email delivery.'
);
?>
<div class="ams-governance-page ams-settings-page" id="ams-settings-root" data-ams-can-email="<?= $isAdmin ? '1' : '0' ?>" data-ams-can-branding="<?= $isAdmin ? '1' : '0' ?>">
    <div class="ams-settings-layout">
        <nav class="ams-settings-nav" aria-label="Settings sections">
            <button type="button" class="active" data-settings-tab="appearance">
                <span data-icon="palette"></span>
                <span><strong>Appearance</strong><small>Workspace theme</small></span>
            </button>
            <button type="button" data-settings-tab="integrations">
                <span data-icon="unplug"></span>
                <span><strong>Integrations</strong><small>Module health</small></span>
            </button>
            <?php if ($isAdmin): ?>
            <button type="button" data-settings-tab="branding">
                <span data-icon="building-2"></span>
                <span><strong>Branding</strong><small>Company name and logo</small></span>
            </button>
            <?php endif; ?>
            <button type="button" data-settings-tab="notifications">
                <span data-icon="bell-ring"></span>
                <span><strong>Notifications</strong><small>Alerts and delivery</small></span>
            </button>
            <?php if ($isAdmin): ?>
            <button type="button" data-settings-tab="email">
                <span data-icon="mail-cog"></span>
                <span><strong>Email delivery</strong><small>SMTP configuration</small></span>
            </button>
            <?php endif; ?>
        </nav>

        <div class="ams-settings-content">
            <section class="ams-settings-panel active" data-settings-panel="appearance">
                <header class="ams-panel-header">
                    <div class="ams-panel-icon"><span data-icon="sun-moon"></span></div>
                    <div><h2>Appearance</h2><p>Use the same workspace theme across every Asset Management page in this browser.</p></div>
                </header>
                <div class="ams-settings-card">
                    <div class="ams-settings-card-head">
                        <div><h3>Theme</h3><p>Choose a clean light workspace or a low-glare dark workspace.</p></div>
                        <span class="ams-settings-state" id="ams-settings-theme-label">Light</span>
                    </div>
                    <div class="ams-theme-options" role="radiogroup" aria-label="Workspace theme">
                        <button type="button" data-theme-choice="light" role="radio" aria-checked="true">
                            <span class="ams-theme-preview light"><i></i><i></i><i></i></span>
                            <span><strong>Light</strong><small>Bright enterprise workspace</small></span>
                            <span class="ams-theme-check" data-icon="check"></span>
                        </button>
                        <button type="button" data-theme-choice="dark" role="radio" aria-checked="false">
                            <span class="ams-theme-preview dark"><i></i><i></i><i></i></span>
                            <span><strong>Dark</strong><small>Reduced glare for extended use</small></span>
                            <span class="ams-theme-check" data-icon="check"></span>
                        </button>
                    </div>
                    <div class="ams-settings-note"><span data-icon="info"></span><span>The top-bar theme control and this setting always stay synchronized.</span></div>
                </div>
            </section>

            <section class="ams-settings-panel" data-settings-panel="integrations" hidden>
                <header class="ams-panel-header">
                    <div class="ams-panel-icon"><span data-icon="unplug"></span></div>
                    <div><h2>Integration health</h2><p>Connectivity status for Finance, HRMS, and Asset Master used by Asset Management workflows.</p></div>
                </header>
                <div class="ams-settings-card">
                    <div class="ams-settings-card-head">
                        <div><h3>Connected modules</h3><p>Only enabled Asset Management integrations are shown.</p></div>
                        <span class="ams-settings-state" id="ams-integration-health-state">Checking</span>
                    </div>
                    <div class="ams-integration-health" id="ams-integration-health" role="status" aria-live="polite">
                        <div class="ams-integration-row"><span class="ams-integration-icon" data-icon="loader"></span><div><strong>Loading…</strong><small>Reading module capability status.</small></div></div>
                    </div>
                    <div class="ams-settings-actions" style="margin-top:12px">
                        <button type="button" class="ams-btn ams-btn-secondary" id="ams-integration-refresh"><span data-icon="refresh-cw"></span>Refresh status</button>
                    </div>
                </div>
            </section>

            <?php if ($isAdmin): ?>
            <section class="ams-settings-panel" data-settings-panel="branding" hidden>
                <header class="ams-panel-header">
                    <div class="ams-panel-icon"><span data-icon="building-2"></span></div>
                    <div><h2>Branding</h2><p>Set the company name and logo shown at the top of the Asset Management sidebar.</p></div>
                </header>
                <form id="ams-branding-settings-form" class="ams-settings-stack" autocomplete="off" enctype="multipart/form-data">
                    <section class="ams-settings-card">
                        <div class="ams-settings-card-head">
                            <div><h3>Company identity</h3><p>These values apply to every user in this brand workspace.</p></div>
                            <span class="ams-settings-state" id="ams-branding-save-state">Not checked</span>
                        </div>
                        <div class="ams-settings-fields">
                            <label class="wide"><span>Company name</span><input name="company_name" id="ams-branding-company-name" maxlength="180" placeholder="Your company name" required></label>
                        </div>
                        <div class="ams-branding-logo-row">
                            <div class="ams-branding-logo-preview" id="ams-branding-logo-preview" aria-hidden="true">
                                <img id="ams-branding-logo-img" alt="" hidden>
                                <span data-icon="boxes" id="ams-branding-logo-fallback"></span>
                            </div>
                            <div class="ams-branding-logo-copy">
                                <label><span>Company logo</span><input type="file" name="logo" id="ams-branding-logo-file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg,image/*"></label>
                                <p class="ams-settings-help">PNG, JPG, WEBP, GIF, or SVG up to 2 MB. Square logos work best in the sidebar.</p>
                                <label class="ams-preference-row compact ams-branding-remove">
                                    <span class="ams-preference-copy"><strong>Remove current logo</strong><small>Restore the default icon after save.</small></span>
                                    <span class="ams-switch"><input type="checkbox" id="ams-branding-remove-logo"><i></i></span>
                                </label>
                            </div>
                        </div>
                        <div class="ams-settings-note"><span data-icon="info"></span><span>Sidebar shows company name, logo, and “Asset Management System” beside the workspace label. The top bar shows your department and role.</span></div>
                    </section>
                    <div class="ams-settings-actions">
                        <button type="submit" class="ams-btn ams-btn-primary" id="ams-branding-save-btn"><span data-icon="save"></span>Save branding</button>
                    </div>
                </form>
            </section>
            <?php endif; ?>

            <section class="ams-settings-panel" data-settings-panel="notifications" hidden>
                <header class="ams-panel-header">
                    <div class="ams-panel-icon"><span data-icon="bell-ring"></span></div>
                    <div><h2>Notifications</h2><p>Control which operational changes appear in the top-bar notification centre.</p></div>
                </header>

                <form id="ams-notification-settings-form" class="ams-settings-stack">
                    <section class="ams-settings-card">
                        <div class="ams-settings-card-head">
                            <div><h3>Delivery behaviour</h3><p>Preferences are saved per user and brand.</p></div>
                            <span class="ams-settings-state" id="ams-notification-save-state">Saved</span>
                        </div>
                        <div class="ams-preference-list">
                            <label class="ams-preference-row">
                                <span class="ams-preference-icon"><span data-icon="inbox"></span></span>
                                <span class="ams-preference-copy"><strong>In-app notifications</strong><small>Show workflow and asset updates in the notification centre.</small></span>
                                <span class="ams-switch"><input type="checkbox" id="ams-notify-in-app" checked><i></i></span>
                            </label>
                            <label class="ams-preference-row">
                                <span class="ams-preference-icon"><span data-icon="badge"></span></span>
                                <span class="ams-preference-copy"><strong>Unread count badge</strong><small>Display the number of unread items on the top-bar bell.</small></span>
                                <span class="ams-switch"><input type="checkbox" id="ams-notify-badge" checked><i></i></span>
                            </label>
                            <label class="ams-preference-row">
                                <span class="ams-preference-icon"><span data-icon="monitor-up"></span></span>
                                <span class="ams-preference-copy"><strong>Desktop alerts</strong><small>Show browser alerts while Asset Management is open.</small></span>
                                <span class="ams-switch"><input type="checkbox" id="ams-notify-desktop"><i></i></span>
                            </label>
                            <label class="ams-preference-row">
                                <span class="ams-preference-icon"><span data-icon="shield-alert"></span></span>
                                <span class="ams-preference-copy"><strong>Priority events only</strong><small>Limit alerts to high-risk, rejected, overdue, Finance, loss, and security events.</small></span>
                                <span class="ams-switch"><input type="checkbox" id="ams-notify-priority"><i></i></span>
                            </label>
                            <label class="ams-preference-row">
                                <span class="ams-preference-icon"><span data-icon="user-round-check"></span></span>
                                <span class="ams-preference-copy"><strong>Include my own actions</strong><small>Notify you about changes performed by your own account.</small></span>
                                <span class="ams-switch"><input type="checkbox" id="ams-notify-own-actions"><i></i></span>
                            </label>
                        </div>
                        <div class="ams-settings-fields two-column">
                            <label><span>Refresh frequency</span><select id="ams-notify-refresh"><option value="60">Every minute</option><option value="120">Every 2 minutes</option><option value="300">Every 5 minutes</option></select></label>
                            <label><span>Timezone</span><select id="ams-notify-timezone"><option value="Asia/Kolkata">Asia/Kolkata</option><option value="UTC">UTC</option></select></label>
                        </div>
                    </section>

                    <section class="ams-settings-card">
                        <div class="ams-settings-card-head"><div><h3>Notification categories</h3><p>Turn off categories that are not relevant to your daily work.</p></div></div>
                        <div class="ams-category-grid">
                            <?php
                            $categories = array(
                                array('requests', 'clipboard-list', 'Requests and approvals', 'Asset requests, procurement, quotations, and approvals'),
                                array('custody', 'arrow-left-right', 'Custody changes', 'Assignments, transfers, returns, and recoveries'),
                                array('service', 'wrench', 'Service lifecycle', 'Repairs, maintenance, warranty, and renewals'),
                                array('incidents', 'triangle-alert', 'Incidents', 'Damage, loss, theft, misuse, and security events'),
                                array('disposal', 'archive', 'Disposal', 'Reviews, execution, Finance gates, and completion'),
                                array('finance', 'landmark', 'Finance handoffs', 'Receipts, refunds, expenses, and write-offs'),
                                array('audits', 'clipboard-check', 'Audit activity', 'Verification audits and high-risk audit events'),
                                array('system', 'settings-2', 'System activity', 'Registration, configuration, and other system updates'),
                            );
                            foreach ($categories as $category): ?>
                            <label class="ams-category-option">
                                <span class="ams-category-icon"><span data-icon="<?= ams_safe($category[1]) ?>"></span></span>
                                <span><strong><?= ams_safe($category[2]) ?></strong><small><?= ams_safe($category[3]) ?></small></span>
                                <span class="ams-switch"><input type="checkbox" data-notification-category="<?= ams_safe($category[0]) ?>" checked><i></i></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="ams-settings-card">
                        <div class="ams-settings-card-head"><div><h3>Quiet hours</h3><p>Keep notifications in the centre but suppress desktop interruptions during the selected period.</p></div></div>
                        <label class="ams-preference-row compact">
                            <span class="ams-preference-icon"><span data-icon="moon-star"></span></span>
                            <span class="ams-preference-copy"><strong>Enable quiet hours</strong><small>Applied using the selected notification timezone.</small></span>
                            <span class="ams-switch"><input type="checkbox" id="ams-notify-quiet-enabled"><i></i></span>
                        </label>
                        <div class="ams-settings-fields two-column" id="ams-quiet-hours-fields">
                            <label><span>From</span><input type="time" id="ams-notify-quiet-from" value="20:00"></label>
                            <label><span>Until</span><input type="time" id="ams-notify-quiet-to" value="08:00"></label>
                        </div>
                    </section>

                    <div class="ams-settings-actions">
                        <button type="submit" class="ams-btn ams-btn-primary" id="ams-notification-save"><span data-icon="save"></span>Save notification settings</button>
                    </div>
                </form>
            </section>

            <?php if ($isAdmin): ?>
            <section class="ams-settings-panel" data-settings-panel="email" hidden>
                <header class="ams-panel-header">
                    <div class="ams-panel-icon"><span data-icon="mail-cog"></span></div>
                    <div><h2>Email delivery</h2><p>Configure the authenticated sender used by procurement RFQ and purchase-order messages.</p></div>
                </header>
                <form id="ams-email-settings-form" class="ams-settings-stack" autocomplete="off">
                    <section class="ams-settings-card">
                        <div class="ams-settings-card-head"><div><h3>Sender identity</h3><p>The sender email should match the authenticated SMTP username.</p></div><span class="ams-settings-state" id="ams-email-save-state">Not checked</span></div>
                        <div class="ams-settings-fields two-column">
                            <label><span>Sender name</span><input name="from_name" id="ams-email-from-name" placeholder="Asset Management"></label>
                            <label><span>Sender email</span><input name="from_email" id="ams-email-from-email" type="email" placeholder="asset-management@example.com"></label>
                        </div>
                    </section>
                    <section class="ams-settings-card">
                        <div class="ams-settings-card-head"><div><h3>SMTP server</h3><p>Use TLS whenever the provider supports it.</p></div></div>
                        <div class="ams-settings-fields two-column">
                            <label class="wide"><span>SMTP host</span><input name="smtp_host" id="ams-email-smtp-host" placeholder="smtp.gmail.com"></label>
                            <label><span>SMTP port</span><input name="smtp_port" id="ams-email-smtp-port" type="number" min="1" max="65535" value="587"></label>
                            <label><span>Encryption</span><select name="smtp_crypto" id="ams-email-smtp-crypto"><option value="tls">TLS</option><option value="ssl">SSL</option><option value="">None</option></select></label>
                            <label><span>SMTP username</span><input name="smtp_user" id="ams-email-smtp-user" type="email" placeholder="Same as sender email"></label>
                            <label><span>SMTP password</span><input name="smtp_pass" id="ams-email-smtp-pass" type="password" placeholder="Leave blank to keep current" autocomplete="new-password"></label>
                        </div>
                        <div class="ams-settings-note" id="ams-email-pass-hint"><span data-icon="shield-check"></span><span>Use an application-specific password where supported.</span></div>
                    </section>
                    <section class="ams-settings-card">
                        <div class="ams-settings-card-head"><div><h3>Public links and testing</h3><p>Vendor-facing links must resolve from outside the local workstation.</p></div></div>
                        <div class="ams-settings-fields">
                            <label><span>Public site URL</span><input name="public_base_url" id="ams-email-public-base-url" placeholder="https://erp.example.com/index.php"></label>
                        </div>
                        <div class="ams-email-test-row">
                            <label><span>Test recipient</span><input type="email" id="ams-email-test-to" placeholder="you@example.com"></label>
                            <button type="button" class="ams-btn ams-btn-secondary" id="ams-email-test-btn"><span data-icon="send"></span>Send test email</button>
                        </div>
                    </section>
                    <div class="ams-settings-actions">
                        <button type="submit" class="ams-btn ams-btn-primary" id="ams-email-save-btn"><span data-icon="save"></span>Save email settings</button>
                    </div>
                </form>
            </section>
            <?php endif; ?>
        </div>
    </div>
</div>
