<?php
$section = isset($section) ? (string) $section : 'general';
$stats = isset($stats) && is_array($stats) ? $stats : array();
$live = isset($live) && is_array($live) ? $live : array();
$summary = isset($summary) && is_array($summary) ? $summary : array();
$totals = isset($stats['totals']) && is_array($stats['totals']) ? $stats['totals'] : array();

$trialCount = (int) ($totals['trial'] ?? 0);
$suspendedCount = (int) ($totals['suspended'] ?? 0);
$inactiveCount = (int) ($totals['inactive'] ?? 0);
$expiredCount = (int) ($totals['expired'] ?? 0);
$expiringCount = (int) ($live['kpis']['expiring_soon'] ?? 0);
if ($expiringCount <= 0 && isset($stats['expiring']) && is_array($stats['expiring'])) {
    $expiringCount = count($stats['expiring']);
}
$activeCount = (int) ($totals['active'] ?? 0);
$brandCount = (int) ($summary['brands'] ?? 0);
$branchCount = (int) ($summary['branches'] ?? 0);
$accessCount = (int) ($summary['access_assignments'] ?? 0);
$openRequests = (int) ($live['kpis']['requests_open'] ?? 0);

$ownerNavCatalogue = isset($ownerNavCatalogue) && is_array($ownerNavCatalogue) ? $ownerNavCatalogue : array();
$ownerNavKeys = isset($ownerNavKeys) && is_array($ownerNavKeys) ? $ownerNavKeys : array('overview', 'brands', 'branches');
$saveOwnerNavUrl = isset($saveOwnerNavUrl) ? (string) $saveOwnerNavUrl : get_uri('api/v1/control-center/save-owner-nav');
$ownerNavLookup = array();
foreach ($ownerNavKeys as $ownerKey) {
    $ownerNavLookup[strtolower(trim((string) $ownerKey))] = true;
}

$tabs = array(
    'general' => 'General',
    'subscriptions' => 'Subscriptions',
    'access' => 'Access',
    'owner_ui' => 'Owner UI',
    'monitoring' => 'Monitoring',
);

ob_start();
echo '<a class="cc-btn cc-btn-primary" href="' . get_uri('control-center/subscriptions') . '"><i data-feather="package" class="icon-14"></i> Subscriptions</a>';
echo '<a class="cc-btn" href="' . get_uri('control-center/access') . '"><i data-feather="key" class="icon-14"></i> Access</a>';
$ccActionsHtml = ob_get_clean();

ob_start();
?>
<div class="cc-settings-tabs">
    <?php foreach ($tabs as $key => $label) { ?>
        <a class="cc-tab <?php echo $section === $key ? 'active' : ''; ?>" href="<?php echo get_uri('control-center/settings?section=' . $key); ?>">
            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
        </a>
    <?php } ?>
</div>

<div class="cc-kpi-strip cols-auto">
    <div class="cc-kpi-card tone-emerald">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="check-circle"></i></span><span class="cc-kpi-label">Active subs</span></div>
        <div class="cc-kpi-value"><?php echo $activeCount; ?></div>
        <div class="cc-kpi-meta">live apps</div>
    </div>
    <div class="cc-kpi-card tone-amber">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="briefcase"></i></span><span class="cc-kpi-label">Brands</span></div>
        <div class="cc-kpi-value"><?php echo $brandCount; ?></div>
        <div class="cc-kpi-meta">clients</div>
    </div>
    <div class="cc-kpi-card tone-sky">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="git-branch"></i></span><span class="cc-kpi-label">Branches</span></div>
        <div class="cc-kpi-value"><?php echo $branchCount; ?></div>
        <div class="cc-kpi-meta">locations</div>
    </div>
    <div class="cc-kpi-card tone-violet">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="key"></i></span><span class="cc-kpi-label">Access</span></div>
        <div class="cc-kpi-value"><?php echo $accessCount; ?></div>
        <div class="cc-kpi-meta">grants</div>
    </div>
    <?php if ($expiringCount > 0) { ?>
    <div class="cc-kpi-card tone-rose">
        <div class="cc-kpi-card-top"><span class="cc-kpi-icon"><i data-feather="alert-triangle"></i></span><span class="cc-kpi-label">Expiring</span></div>
        <div class="cc-kpi-value"><?php echo $expiringCount; ?></div>
        <div class="cc-kpi-meta">next 14 days</div>
    </div>
    <?php } ?>
</div>

<?php if ($section === 'general') {
    $ccPalettes = array(
        array('id' => 'emerald', 'label' => 'Emerald Pro', 'desc' => 'Default · emerald + mint', 'swatches' => array('#ffffff', '#059669', '#10b981', '#34d399')),
        array('id' => 'teal', 'label' => 'Teal Ops', 'desc' => 'Teal primary + cyan accent', 'swatches' => array('#ffffff', '#0d9488', '#06b6d4', '#14b8a6')),
        array('id' => 'ocean', 'label' => 'Ocean Dual', 'desc' => 'Teal-green + ocean blue', 'swatches' => array('#ffffff', '#0f766e', '#0284c7', '#38bdf8')),
        array('id' => 'amber', 'label' => 'Amber Signal', 'desc' => 'Warm amber + gold accent', 'swatches' => array('#ffffff', '#d97706', '#f59e0b', '#fbbf24')),
        array('id' => 'slate', 'label' => 'Slate Graphite', 'desc' => 'Steel slate + ice accent', 'swatches' => array('#ffffff', '#334155', '#64748b', '#94a3b8')),
        array('id' => 'indigo', 'label' => 'Indigo Console', 'desc' => 'Indigo primary + soft violet', 'swatches' => array('#ffffff', '#4338ca', '#6366f1', '#818cf8')),
        array('id' => 'sapphire', 'label' => 'Sapphire Navy', 'desc' => 'Blue primary (optional)', 'swatches' => array('#ffffff', '#1d4ed8', '#0ea5e9', '#0d9488')),
    );
    ?>
    <div class="cc-surface-section">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Appearance</h2></div>
        <p class="cc-muted-note" style="margin:0 0 12px;">Choose light/dark mode and a color theme. Saved on this device.</p>
        <div class="cc-appearance-row" role="group" aria-label="Light or dark mode">
            <button type="button" class="cc-mode-card" data-cc-mode="light">
                <strong>Light</strong>
                <small>Bright workspace</small>
            </button>
            <button type="button" class="cc-mode-card" data-cc-mode="dark">
                <strong>Dark</strong>
                <small>Low-glare ops</small>
            </button>
        </div>
        <div class="cc-section-head" style="margin:4px 0 12px;"><h3 style="margin:0;font-size:0.95rem;">Color theme</h3></div>
        <div class="cc-palette-grid" role="listbox" aria-label="Color theme">
            <?php foreach ($ccPalettes as $pal) { ?>
                <button type="button"
                    class="cc-palette-card"
                    role="option"
                    data-cc-palette-option="<?php echo htmlspecialchars($pal['id'], ENT_QUOTES, 'UTF-8'); ?>"
                    aria-label="<?php echo htmlspecialchars($pal['label'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="cc-palette-swatches" aria-hidden="true">
                        <?php foreach ($pal['swatches'] as $hex) { ?>
                            <span style="background:<?php echo htmlspecialchars($hex, ENT_QUOTES, 'UTF-8'); ?>;"></span>
                        <?php } ?>
                    </div>
                    <div>
                        <strong><?php echo htmlspecialchars($pal['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <small><?php echo htmlspecialchars($pal['desc'], ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                </button>
            <?php } ?>
        </div>
    </div>

    <div class="cc-surface-section">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Platform operations</h2></div>
        <div class="cc-settings-grid">
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/brands'); ?>">
                <strong>Brands directory</strong>
                <span>Create and manage ERP client brands · <?php echo $brandCount; ?> brands</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/branches'); ?>">
                <strong>Branches directory</strong>
                <span>Locations and head offices · <?php echo $branchCount; ?> branches</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions'); ?>">
                <strong>Subscription desk</strong>
                <span>Activate, renew, expire, and bulk-manage apps</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/access'); ?>">
                <strong>Access console</strong>
                <span>Grant / revoke user application access</span>
            </a>
        </div>
    </div>

    <div class="cc-surface-section cc-surface-section-last">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Required defaults</h2></div>
        <div class="cc-pref-row">
            <div>
                <strong>Default new subscription status</strong>
                <div class="cc-muted-note">Applied when creating subscriptions from Control Center.</div>
            </div>
            <select id="ccPrefDefaultStatus" class="cc-select" style="width:auto; min-width:150px;">
                <option value="active">Active</option>
                <option value="trial">Trial</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Default trial length</strong>
                <div class="cc-muted-note">Days used for trial / renew / extend actions.</div>
            </div>
            <select id="ccPrefTrialDays" class="cc-select" style="width:auto; min-width:150px;">
                <?php foreach (array(7, 14, 30, 60, 90) as $d) { ?>
                    <option value="<?php echo $d; ?>" <?php echo $d === 30 ? 'selected' : ''; ?>><?php echo $d; ?> days</option>
                <?php } ?>
            </select>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Expiry warning window</strong>
                <div class="cc-muted-note">Highlight subscriptions expiring within this window.</div>
            </div>
            <select id="ccPrefExpiryWindow" class="cc-select" style="width:auto; min-width:150px;">
                <?php foreach (array(7, 14, 30) as $d) { ?>
                    <option value="<?php echo $d; ?>" <?php echo $d === 14 ? 'selected' : ''; ?>><?php echo $d; ?> days</option>
                <?php } ?>
            </select>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Default access level</strong>
                <div class="cc-muted-note">Suggested level when granting new user access.</div>
            </div>
            <select id="ccPrefAccessLevel" class="cc-select" style="width:auto; min-width:150px;">
                <?php foreach (array('viewer', 'operator', 'manager', 'admin', 'owner') as $lv) { ?>
                    <option value="<?php echo $lv; ?>" <?php echo $lv === 'viewer' ? 'selected' : ''; ?>><?php echo ucfirst($lv); ?></option>
                <?php } ?>
            </select>
        </div>
        <button type="button" class="cc-btn cc-btn-primary" id="ccPrefSaveGeneral">Save general settings</button>
        <span class="cc-chip" id="ccPrefSavedGeneral" style="display:none;">Saved</span>
    </div>

<?php } elseif ($section === 'subscriptions') { ?>
    <div class="cc-surface-section">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Subscription health</h2></div>
        <div class="cc-settings-grid">
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions'); ?>">
                <strong>Open subscription desk</strong>
                <span>Filter, edit, and manage every brand/app subscription.</span>
            </a>
            <?php
            echo modal_anchor(
                get_uri('control-center/modal-form-manage-subscriptions'),
                '<strong>Manage subscription</strong><span>Create or update plan, limits, duration days, and permissions.</span>',
                array('class' => 'cc-settings-card', 'title' => 'Manage Subscription', 'data-modal-lg' => '1')
            );
            ?>
        </div>
    </div>

    <div class="cc-surface-section">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Attention queues</h2></div>
        <div class="cc-settings-grid">
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions?status=trial'); ?>">
                <strong>Trial subscriptions</strong>
                <span><?php echo $trialCount; ?> trial row(s) need review or conversion.</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions?expiring=14'); ?>">
                <strong>Expiring soon</strong>
                <span><?php echo $expiringCount; ?> subscription(s) within 14 days.</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions?status=suspended'); ?>">
                <strong>Suspended apps</strong>
                <span><?php echo $suspendedCount; ?> locked / paused subscription(s).</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions?status=expired'); ?>">
                <strong>Expired</strong>
                <span><?php echo $expiredCount; ?> expired subscription(s) to renew or clean up.</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions?status=inactive'); ?>">
                <strong>Inactive</strong>
                <span><?php echo $inactiveCount; ?> inactive subscription(s).</span>
            </a>
        </div>
    </div>

    <div class="cc-surface-section cc-surface-section-last">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Subscription policy</h2></div>
        <div class="cc-pref-row">
            <div>
                <strong>Require brand-wide before branch</strong>
                <div class="cc-muted-note">Branch subscriptions should only be created when brand-level app is active.</div>
            </div>
            <label class="cc-switch">
                <input type="checkbox" id="ccPrefRequireBrandWide" checked>
                <span>Enabled</span>
            </label>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Warn on expire past-due</strong>
                <div class="cc-muted-note">Confirm before marking past-due active/trial rows as expired.</div>
            </div>
            <label class="cc-switch">
                <input type="checkbox" id="ccPrefWarnExpireDue" checked>
                <span>Confirm</span>
            </label>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Default renew / extend days</strong>
                <div class="cc-muted-note">Used by Manage modal and row actions when days are not overridden.</div>
            </div>
            <select id="ccPrefRenewDays" class="cc-select" style="width:auto; min-width:150px;">
                <?php foreach (array(7, 14, 30, 60, 90) as $d) { ?>
                    <option value="<?php echo $d; ?>" <?php echo $d === 30 ? 'selected' : ''; ?>><?php echo $d; ?> days</option>
                <?php } ?>
            </select>
        </div>
        <button type="button" class="cc-btn cc-btn-primary" id="ccPrefSaveSubs">Save subscription settings</button>
        <span class="cc-chip" id="ccPrefSavedSubs" style="display:none;">Saved</span>
    </div>

<?php } elseif ($section === 'access') { ?>
    <div class="cc-surface-section">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Access control</h2></div>
        <div class="cc-settings-grid">
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/access'); ?>">
                <strong>Access console</strong>
                <span>Review, edit, and revoke user application grants · <?php echo $accessCount; ?> rows</span>
            </a>
            <?php
            echo modal_anchor(
                get_uri('control-center/modal-form-access'),
                '<strong>Grant access now</strong><span>Assign a user to a subscribed brand application.</span>',
                array('class' => 'cc-settings-card', 'title' => 'Grant Access')
            );
            ?>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/subscriptions'); ?>">
                <strong>Check subscriptions first</strong>
                <span>Access requires an active brand/app subscription.</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/access?status=disabled'); ?>">
                <strong>Disabled grants</strong>
                <span>Find and restore or revoke disabled access rows.</span>
            </a>
        </div>
    </div>

    <div class="cc-surface-section cc-surface-section-last">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Access defaults</h2></div>
        <div class="cc-pref-row">
            <div>
                <strong>Default access level</strong>
                <div class="cc-muted-note">Pre-selected when opening Grant Access.</div>
            </div>
            <select id="ccPrefAccessLevel2" class="cc-select" style="width:auto; min-width:150px;">
                <?php foreach (array('viewer', 'operator', 'manager', 'admin', 'owner') as $lv) { ?>
                    <option value="<?php echo $lv; ?>" <?php echo $lv === 'viewer' ? 'selected' : ''; ?>><?php echo ucfirst($lv); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Confirm before revoke</strong>
                <div class="cc-muted-note">Ask for confirmation when revoking user application access.</div>
            </div>
            <label class="cc-switch">
                <input type="checkbox" id="ccPrefConfirmRevoke" checked>
                <span>Confirm</span>
            </label>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Prefer brand-wide grants</strong>
                <div class="cc-muted-note">Default new grants to brand-wide instead of a single branch.</div>
            </div>
            <label class="cc-switch">
                <input type="checkbox" id="ccPrefPreferBrandWide" checked>
                <span>Brand-wide</span>
            </label>
        </div>
        <p class="cc-muted-note" style="margin:0 0 12px;">
            Important: a brand must already have an active subscription for the application before access can be granted.
        </p>
        <button type="button" class="cc-btn cc-btn-primary" id="ccPrefSaveAccess">Save access settings</button>
        <span class="cc-chip" id="ccPrefSavedAccess" style="display:none;">Saved</span>
    </div>

<?php } elseif ($section === 'owner_ui') { ?>
    <div class="cc-surface-section cc-surface-section-last">
        <div class="cc-section-head" style="margin-bottom:12px;">
            <h2>Brand owner Control Center modules</h2>
        </div>
        <p class="cc-muted-note" style="margin:0 0 14px;">
            Super-admin (user 177) can choose which Control Center screens brand owners see.
            Owners only access their own brands and data. Admin keeps full access to every company.
        </p>
        <form id="cc-owner-nav-form" class="cc-mini-form">
            <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
            <div class="cc-module-multi" style="max-width:520px;">
                <?php if (!$ownerNavCatalogue) { ?>
                    <p class="cc-brand-id-hint">No owner modules are configured in the catalogue.</p>
                <?php } else {
                    foreach ($ownerNavCatalogue as $item) {
                        $key = strtolower(trim((string) ($item['key'] ?? '')));
                        if ($key === '') {
                            continue;
                        }
                        $label = trim((string) ($item['label'] ?? $key));
                        $checked = isset($ownerNavLookup[$key]);
                        ?>
                        <label class="cc-module-multi-item">
                            <input type="checkbox" name="modules[]" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $checked ? 'checked' : ''; ?>>
                            <span><strong><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong> <em><?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?></em></span>
                        </label>
                    <?php }
                } ?>
            </div>
            <div style="margin-top:14px; display:flex; gap:10px; align-items:center;">
                <button type="submit" class="cc-btn cc-btn-primary" id="ccOwnerNavSave">Save owner UI</button>
                <span class="cc-chip" id="ccOwnerNavSaved" style="display:none;">Saved</span>
                <span id="ccOwnerNavMsg" class="cc-muted-note"></span>
            </div>
        </form>
    </div>
    <script type="text/javascript">
    (function ($) {
        if (!$) { return; }
        $('#cc-owner-nav-form').on('submit', function (e) {
            e.preventDefault();
            var modules = [];
            $(this).find('input[name="modules[]"]:checked').each(function () {
                modules.push($(this).val());
            });
            if (!modules.length) {
                $('#ccOwnerNavMsg').text('Select at least one module for owners.');
                return;
            }
            var payload = $(this).serializeArray();
            payload = payload.filter(function (item) { return item.name !== 'modules[]'; });
            modules.forEach(function (m) {
                payload.push({ name: 'modules[]', value: m });
            });
            if (window.ccAttachCsrf) {
                var csrfObj = window.ccAttachCsrf({});
                Object.keys(csrfObj || {}).forEach(function (k) {
                    payload.push({ name: k, value: csrfObj[k] });
                });
            }
            $('#ccOwnerNavSave').prop('disabled', true).text('Saving…');
            $.ajax({
                url: <?php echo json_encode($saveOwnerNavUrl); ?>,
                method: 'POST',
                data: $.param(payload, true),
                dataType: 'json'
            }).done(function (res) {
                if (window.ccUpdateCsrfFromPayload) { window.ccUpdateCsrfFromPayload(res); }
                $('#ccOwnerNavSave').prop('disabled', false).text('Save owner UI');
                if (res && res.success) {
                    $('#ccOwnerNavSaved').show();
                    $('#ccOwnerNavMsg').text(res.message || 'Saved.');
                    setTimeout(function () { $('#ccOwnerNavSaved').fadeOut(); }, 1800);
                } else {
                    $('#ccOwnerNavMsg').text((res && res.message) ? res.message : 'Save failed.');
                }
            }).fail(function () {
                $('#ccOwnerNavSave').prop('disabled', false).text('Save owner UI');
                $('#ccOwnerNavMsg').text('Save failed.');
            });
        });
    })(window.jQuery);
    </script>

<?php } else { ?>
    <div class="cc-surface-section">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Monitoring shortcuts</h2></div>
        <div class="cc-settings-grid">
            <a class="cc-settings-card" href="<?php echo get_uri('control-center'); ?>">
                <strong>Overview live</strong>
                <span>Command center graphs and live KPIs</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/analytics'); ?>">
                <strong>Platform analytics</strong>
                <span>Requests, audit, subscriptions, DB footprint</span>
            </a>
            <a class="cc-settings-card" href="<?php echo get_uri('control-center/activity'); ?>">
                <strong>Activity monitor</strong>
                <span>Audit stream and ERP request tracking · <?php echo $openRequests; ?> open requests</span>
            </a>
        </div>
    </div>

    <div class="cc-surface-section cc-surface-section-last">
        <div class="cc-section-head" style="margin-bottom:12px;"><h2>Console &amp; monitoring preferences</h2></div>
        <div class="cc-pref-row">
            <div>
                <strong>Live refresh interval</strong>
                <div class="cc-muted-note">Overview auto-refresh cadence (browser local).</div>
            </div>
            <select id="ccPrefInterval" class="cc-select" style="width:auto; min-width:150px;">
                <option value="8000">8 seconds</option>
                <option value="12000" selected>12 seconds</option>
                <option value="20000">20 seconds</option>
                <option value="30000">30 seconds</option>
                <option value="60000">60 seconds</option>
            </select>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Default analytics window</strong>
                <div class="cc-muted-note">Preferred days range for Analytics and live metrics.</div>
            </div>
            <select id="ccPrefDays" class="cc-select" style="width:auto; min-width:150px;">
                <?php foreach (array(7, 14, 30, 60, 90) as $d) { ?>
                    <option value="<?php echo $d; ?>" <?php echo $d === 14 ? 'selected' : ''; ?>><?php echo $d; ?> days</option>
                <?php } ?>
            </select>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Auto-refresh Overview</strong>
                <div class="cc-muted-note">Start with live refresh enabled on Control Center home.</div>
            </div>
            <label class="cc-switch">
                <input type="checkbox" id="ccPrefAutoLive" checked>
                <span>On</span>
            </label>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Activity dense stream</strong>
                <div class="cc-muted-note">Prefer compact monitor rows in Activity.</div>
            </div>
            <label class="cc-switch">
                <input type="checkbox" id="ccPrefDenseActivity" checked>
                <span>Compact</span>
            </label>
        </div>
        <div class="cc-pref-row">
            <div>
                <strong>Show expiring alerts on Overview</strong>
                <div class="cc-muted-note">Surface subscription expiry warnings in live KPIs.</div>
            </div>
            <label class="cc-switch">
                <input type="checkbox" id="ccPrefShowExpiring" checked>
                <span>Show</span>
            </label>
        </div>
        <button type="button" class="cc-btn cc-btn-primary" id="ccPrefSaveMonitor">Save monitoring settings</button>
        <span class="cc-chip" id="ccPrefSavedMonitor" style="display:none;">Saved</span>
    </div>
<?php } ?>

<script>
(function () {
    function get(key, fallback) {
        var v = localStorage.getItem(key);
        return v === null || v === '' ? fallback : v;
    }
    function set(key, value) {
        localStorage.setItem(key, value);
    }
    function bindSelect(id, key, fallback) {
        var el = document.getElementById(id);
        if (!el) { return null; }
        el.value = get(key, fallback);
        return el;
    }
    function bindCheck(id, key, fallbackOn) {
        var el = document.getElementById(id);
        if (!el) { return null; }
        el.checked = get(key, fallbackOn ? '1' : '0') === '1';
        return el;
    }
    function flash(id) {
        var chip = document.getElementById(id);
        if (!chip) { return; }
        chip.style.display = 'inline-flex';
        setTimeout(function () { chip.style.display = 'none'; }, 2000);
    }

    bindSelect('ccPrefDefaultStatus', 'cc_default_sub_status', 'active');
    bindSelect('ccPrefTrialDays', 'cc_trial_days', '30');
    bindSelect('ccPrefExpiryWindow', 'cc_expiry_window', '14');
    bindSelect('ccPrefAccessLevel', 'cc_default_access_level', 'viewer');
    bindSelect('ccPrefAccessLevel2', 'cc_default_access_level', 'viewer');
    bindSelect('ccPrefRenewDays', 'cc_renew_days', '30');
    bindSelect('ccPrefInterval', 'cc_live_interval', '12000');
    bindSelect('ccPrefDays', 'cc_live_days', '14');
    bindCheck('ccPrefRequireBrandWide', 'cc_require_brand_wide', true);
    bindCheck('ccPrefWarnExpireDue', 'cc_warn_expire_due', true);
    bindCheck('ccPrefConfirmRevoke', 'cc_confirm_revoke', true);
    bindCheck('ccPrefPreferBrandWide', 'cc_prefer_brand_wide', true);
    bindCheck('ccPrefAutoLive', 'cc_auto_live', true);
    bindCheck('ccPrefDenseActivity', 'cc_dense_activity', true);
    bindCheck('ccPrefShowExpiring', 'cc_show_expiring', true);

    var btnG = document.getElementById('ccPrefSaveGeneral');
    if (btnG) {
        btnG.addEventListener('click', function () {
            set('cc_default_sub_status', document.getElementById('ccPrefDefaultStatus').value);
            set('cc_trial_days', document.getElementById('ccPrefTrialDays').value);
            set('cc_expiry_window', document.getElementById('ccPrefExpiryWindow').value);
            set('cc_default_access_level', document.getElementById('ccPrefAccessLevel').value);
            flash('ccPrefSavedGeneral');
        });
    }

    var btnS = document.getElementById('ccPrefSaveSubs');
    if (btnS) {
        btnS.addEventListener('click', function () {
            set('cc_require_brand_wide', document.getElementById('ccPrefRequireBrandWide').checked ? '1' : '0');
            set('cc_warn_expire_due', document.getElementById('ccPrefWarnExpireDue').checked ? '1' : '0');
            set('cc_renew_days', document.getElementById('ccPrefRenewDays').value);
            set('cc_trial_days', document.getElementById('ccPrefRenewDays').value);
            flash('ccPrefSavedSubs');
        });
    }

    var btnA = document.getElementById('ccPrefSaveAccess');
    if (btnA) {
        btnA.addEventListener('click', function () {
            set('cc_default_access_level', document.getElementById('ccPrefAccessLevel2').value);
            set('cc_confirm_revoke', document.getElementById('ccPrefConfirmRevoke').checked ? '1' : '0');
            set('cc_prefer_brand_wide', document.getElementById('ccPrefPreferBrandWide').checked ? '1' : '0');
            flash('ccPrefSavedAccess');
        });
    }

    var btnM = document.getElementById('ccPrefSaveMonitor');
    if (btnM) {
        btnM.addEventListener('click', function () {
            set('cc_live_interval', document.getElementById('ccPrefInterval').value);
            set('cc_live_days', document.getElementById('ccPrefDays').value);
            set('cc_auto_live', document.getElementById('ccPrefAutoLive').checked ? '1' : '0');
            set('cc_dense_activity', document.getElementById('ccPrefDenseActivity').checked ? '1' : '0');
            set('cc_show_expiring', document.getElementById('ccPrefShowExpiring').checked ? '1' : '0');
            flash('ccPrefSavedMonitor');
        });
    }

    // Appearance: light/dark + color palettes (persisted on this device).
    function syncAppearanceUi() {
        var mode = window.CCTheme ? window.CCTheme.get() : 'light';
        document.querySelectorAll('[data-cc-mode]').forEach(function (el) {
            el.classList.toggle('is-active', el.getAttribute('data-cc-mode') === mode);
        });
        var palette = window.CCPalette ? window.CCPalette.get() : 'emerald';
        document.querySelectorAll('[data-cc-palette-option]').forEach(function (el) {
            el.classList.toggle('is-active', el.getAttribute('data-cc-palette-option') === palette);
        });
    }
    document.querySelectorAll('[data-cc-mode]').forEach(function (el) {
        el.addEventListener('click', function () {
            if (window.CCTheme) {
                window.CCTheme.set(el.getAttribute('data-cc-mode'));
            }
            syncAppearanceUi();
        });
    });
    document.querySelectorAll('[data-cc-palette-option]').forEach(function (el) {
        el.addEventListener('click', function () {
            var id = el.getAttribute('data-cc-palette-option');
            if (window.CCPalette && id) {
                window.CCPalette.set(id);
            } else if (id) {
                // Fallback if helper not ready — still switch the live CSS attribute.
                document.documentElement.setAttribute('data-cc-palette', id);
                try { localStorage.setItem('cc_palette', id); } catch (err) {}
            }
            syncAppearanceUi();
        });
    });
    syncAppearanceUi();
})();
</script>
<?php
$ccBodyHtml = ob_get_clean();

echo view('ControlCenter/_shell', array(
    'ccActiveNav' => 'settings',
    'ccTitle' => 'Settings',
    'ccSubtitle' => 'Required platform defaults, subscription policy, access rules, and monitoring preferences.',
    'ccActionsHtml' => $ccActionsHtml,
    'ccBodyHtml' => $ccBodyHtml,
    'ccIsAdmin' => true,
));
