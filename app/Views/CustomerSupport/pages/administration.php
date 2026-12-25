<?php
$section = isset($adminSection) ? $adminSection : 'overview';
$csAdJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csAdJson !== '') {
    $csAdAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csAdPerms = isset($csAdAuth['permissions']) && is_array($csAdAuth['permissions']) ? $csAdAuth['permissions'] : array();
    $csAdAll = !empty($csAdAuth['compatibility_mode']) || !empty($csAdPerms['__all__']);
    $canManage = $csAdAll || !empty($csAdPerms['admin.settings.manage']);
    $canRun = $csAdAll || !empty($csAdPerms['admin.maintenance']);
    $canRetain = $csAdAll || !empty($csAdPerms['admin.retention.manage']);
    $csAdQuery = array();
    $csAdRaw = parse_url($csAdJson, PHP_URL_QUERY);
    if (is_string($csAdRaw)) {
        parse_str($csAdRaw, $csAdQuery);
    }
    $section = isset($csAdQuery['section']) && $csAdQuery['section'] !== '' ? (string) $csAdQuery['section'] : 'home';
}
$sections = isset($adminSections) && is_array($adminSections) ? $adminSections : array();
$canManage = !empty($canManageSettings);
$canRun = !empty($canRunMaintenance);
$canRetain = !empty($canManageRetention);
$portal = isset($portalSettings) && is_array($portalSettings) ? $portalSettings : array();
$features = isset($featureSettings) && is_array($featureSettings) ? $featureSettings : array();
$retention = isset($retentionSettings) && is_array($retentionSettings) ? $retentionSettings : array();
$workerCfg = isset($workerSettings) && is_array($workerSettings) ? $workerSettings : array();
$health = isset($adminHealth) && is_array($adminHealth) ? $adminHealth : array();
$modules = isset($adminModules) && is_array($adminModules) ? $adminModules : array();
$workers = isset($adminWorkers) && is_array($adminWorkers) ? $adminWorkers : array();
$history = isset($adminWorkerHistory) && is_array($adminWorkerHistory) ? $adminWorkerHistory : array();
$audit = isset($adminAudit) && is_array($adminAudit) ? $adminAudit : array();
$teams = isset($adminTeams) && is_array($adminTeams) ? $adminTeams : array();
$preview = isset($retentionPreview) && is_array($retentionPreview) ? $retentionPreview : null;
$clients = isset($integrationClients) && is_array($integrationClients) ? $integrationClients : array();
$adminUrl = function ($key) {
    return site_url('customer-support/administration?section=' . $key);
};
$statusClass = function ($status) {
    $status = strtolower((string) $status);
    if ($status === 'healthy' || $status === 'enabled') {
        return 'ok';
    }
    if ($status === 'disabled' || $status === 'not configured') {
        return 'off';
    }
    if ($status === 'warning' || $status === 'stale' || $status === 'never run') {
        return 'warn';
    }
    return 'err';
};
?>
<style>
.cs-ad-head{margin:0 0 16px}
.cs-ad-head h1{margin:0;font-size:26px;line-height:1.2;font-weight:700;color:var(--cs-text)}
.cs-ad-head p{margin:6px 0 0;color:var(--cs-text-muted);font-size:14px}
.cs-ad-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:var(--cs-radius-sm);box-shadow:var(--cs-shadow-sm);margin-bottom:18px;overflow:hidden}
.cs-ad-kpi{display:flex;gap:12px;align-items:flex-start;min-width:0;padding:16px 18px}
.cs-ad-kpi + .cs-ad-kpi{border-left:1px solid var(--cs-border)}
.cs-ad-kpi-icon{width:40px;height:40px;flex:none;display:grid;place-items:center;border-radius:10px}
.cs-ad-kpi-icon svg{width:18px;height:18px}
.cs-ad-kpi-icon.ok{background:var(--cs-success-soft);color:var(--cs-success)}
.cs-ad-kpi-icon.info{background:color-mix(in srgb,#7c3aed 16%,var(--cs-surface));color:#7c3aed}
.cs-ad-kpi-icon.bad{background:var(--cs-danger-soft);color:var(--cs-danger)}
.cs-ad-kpi-icon.portal{background:var(--cs-brand-soft);color:var(--cs-brand-strong)}
.cs-ad-kpi-icon.unknown,.cs-ad-kpi-icon.off,.cs-ad-kpi-icon.warn{background:var(--cs-surface-2);color:var(--cs-text-muted)}
.cs-ad-kpi-icon.warn{color:var(--cs-warning);background:var(--cs-warning-soft)}
.cs-ad-kpi strong{display:block;margin-top:2px;font-size:18px;font-weight:700;color:var(--cs-text)}
.cs-ad-kpi span{display:block;font-size:12px;font-weight:650;color:var(--cs-text-muted)}
.cs-ad-kpi small{display:block;margin-top:2px;color:var(--cs-text-muted);font-size:12.5px}
.cs-ad-cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px}
.cs-ad-link{display:flex;flex-direction:column;min-width:0;min-height:168px;padding:20px;background:var(--cs-surface);color:var(--cs-text);border:1px solid var(--cs-border);border-radius:var(--cs-radius-sm);box-shadow:var(--cs-shadow-sm);text-decoration:none}
.cs-ad-link:hover{border-color:var(--cs-brand);box-shadow:var(--cs-shadow-md);text-decoration:none}
.cs-ad-link:focus-visible{outline:2px solid var(--cs-brand);outline-offset:2px}
.cs-ad-link-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:12px;margin-bottom:12px}
.cs-ad-link-icon svg{width:22px;height:22px}
.cs-ad-link h2{margin:0 0 6px;font-size:16px;font-weight:700;color:var(--cs-text)}
.cs-ad-link p{margin:0;color:var(--cs-text-muted);font-size:13.5px;line-height:1.45}
.cs-ad-link em{display:inline-flex;align-items:center;gap:6px;margin-top:auto;padding-top:16px;font-style:normal;font-weight:650;font-size:13.5px;color:var(--cs-brand-strong)}
.cs-ad-tone-orange{background:var(--cs-warning-soft);color:var(--cs-warning)}
.cs-ad-tone-blue{background:var(--cs-brand-soft);color:var(--cs-brand-strong)}
.cs-ad-tone-green{background:var(--cs-success-soft);color:var(--cs-success)}
.cs-ad-tone-purple{background:color-mix(in srgb,#7c3aed 16%,var(--cs-surface));color:#7c3aed}
.cs-ad-tone-amber{background:color-mix(in srgb,#d97706 16%,var(--cs-surface));color:#b45309}
.cs-ad-tone-rose{background:var(--cs-danger-soft);color:var(--cs-danger)}
html[data-cs-theme="dark"] .cs-ad-tone-purple{color:#c4b5fd}
html[data-cs-theme="dark"] .cs-ad-tone-amber{color:#fbbf24}
html[data-cs-theme="dark"] .cs-ad-kpi-icon.info{color:#c4b5fd}
.cs-ad-back{display:inline-flex;margin:0 0 14px;color:var(--cs-brand-strong);font-weight:650;text-decoration:none}
.cs-ad-content{min-width:0}
@media (max-width:1100px){.cs-ad-kpis,.cs-ad-cards{grid-template-columns:repeat(2,minmax(0,1fr))}.cs-ad-kpi:nth-child(odd){border-left:0}.cs-ad-kpi:nth-child(n+3){border-top:1px solid var(--cs-border)}}
@media (max-width:700px){.cs-ad-kpis,.cs-ad-cards{grid-template-columns:1fr}.cs-ad-kpi{border-left:0;border-top:1px solid var(--cs-border)}.cs-ad-kpi:first-child{border-top:0}}
.cs-ad-card{background:var(--cs-surface);color:var(--cs-text);border:1px solid var(--cs-border);border-radius:var(--cs-radius-lg);padding:16px;margin-bottom:16px;min-width:0}
.cs-ad-card{overflow-x:auto}
.cs-ad-muted{color:var(--cs-text-muted)}
.cs-ad-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px}
.cs-ad-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
.cs-ad-form label{display:block;font-size:.8rem;color:var(--cs-text-muted);margin-bottom:4px}
.cs-ad-form input,.cs-ad-form select,textarea.cs-ad-input{width:100%;padding:8px 10px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text)}
.cs-ad-table{width:100%;border-collapse:collapse}
.cs-ad-table th,.cs-ad-table td{padding:8px;border-bottom:1px solid var(--cs-border-soft);text-align:left;font-size:.86rem;color:var(--cs-text)}
.cs-ad-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:.75rem}
.cs-ad-pill.ok{background:var(--cs-success-soft);color:var(--cs-success)}
.cs-ad-pill.warn{background:var(--cs-warning-soft);color:var(--cs-warning)}
.cs-ad-pill.err{background:var(--cs-danger-soft);color:var(--cs-danger)}
.cs-ad-pill.off{background:var(--cs-surface-2);color:var(--cs-text-muted)}
.cs-ad-page .cs-an-btn,
.cs-ad-page a.cs-an-btn,
.cs-ad-page button.cs-an-btn{
    display:inline-flex;align-items:center;justify-content:center;
    padding:9px 14px;border-radius:10px;border:1px solid transparent;
    background:var(--cs-brand);color:#fff;text-decoration:none;font-size:.86rem;font-weight:600;
    line-height:1.2;cursor:pointer;
    transition:background .15s ease,border-color .15s ease,color .15s ease
}
.cs-ad-page .cs-an-btn:hover,
.cs-ad-page a.cs-an-btn:hover,
.cs-ad-page button.cs-an-btn:hover{background:var(--cs-brand-strong);color:#fff;text-decoration:none}
.cs-ad-page .cs-an-btn.ghost,
.cs-ad-page a.cs-an-btn.ghost,
.cs-ad-page button.cs-an-btn.ghost{background:var(--cs-brand-soft);color:var(--cs-brand-strong);border-color:transparent}
.cs-ad-page .cs-an-btn.ghost:hover,
.cs-ad-page a.cs-an-btn.ghost:hover,
.cs-ad-page button.cs-an-btn.ghost:hover{background:var(--cs-brand-soft-2);color:var(--cs-brand-strong)}
</style>
<div class="cs-ad-page">
    <?php if ($section === 'home'): ?>
        <?php $dash = isset($adminDashboard) && is_array($adminDashboard) ? $adminDashboard : array(); ?>
        <div class="cs-ad-head">
            <h1>Administration</h1>
            <p>Configure, monitor and maintain Customer Support.</p>
        </div>
        <section class="cs-ad-kpis" aria-label="System status">
            <?php
            $kpis = array(
                array('key' => 'workers', 'label' => 'Workers Running', 'icon' => 'gear'),
                array('key' => 'audit', 'label' => 'Last Audit Event', 'icon' => 'file'),
                array('key' => 'failed', 'label' => 'Failed Notifications', 'icon' => 'mail'),
                array('key' => 'portal', 'label' => 'Portal Status', 'icon' => 'monitor')
            );
            $icons = array(
                'gear' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M4.8 6.2l1.6 1.6M17.6 16.2l1.6 1.6M3.5 12h2.2M18.3 12h2.2M4.8 17.8l1.6-1.6M17.6 7.8l1.6-1.6"/></svg>',
                'file' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 3.5h7l5 5V20a1.5 1.5 0 0 1-1.5 1.5h-10.5A1.5 1.5 0 0 1 5.5 20V5A1.5 1.5 0 0 1 7 3.5Z"/><path d="M14 3.5V9h5.5"/><path d="M8.5 13h7M8.5 16.5h5"/></svg>',
                'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7.5h16v10H4z"/><path d="m4.5 8 7.5 6 7.5-6"/></svg>',
                'monitor' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="12" rx="1.5"/><path d="M8 20h8M12 16.5V20"/></svg>'
            );
            foreach ($kpis as $kpi):
                $item = isset($dash[$kpi['key']]) && is_array($dash[$kpi['key']]) ? $dash[$kpi['key']] : array('state' => 'unknown', 'value' => 'Unknown', 'detail' => '');
                $tone = isset($item['state']) ? (string) $item['state'] : 'unknown';
            ?>
                <div class="cs-ad-kpi">
                    <div class="cs-ad-kpi-icon <?= esc($tone) ?>"><?= $icons[$kpi['icon']] ?></div>
                    <div>
                        <span><?= esc($kpi['label']) ?></span>
                        <strong class="cs-ad-kpi-value"><?= $csAdJson !== '' ? '...' : esc(isset($item['value']) ? $item['value'] : 'Unknown') ?></strong>
                        <small><?= esc(isset($item['detail']) ? $item['detail'] : '') ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
        <section class="cs-ad-cards" aria-label="Administration tools">
            <?php
            $cards = array(
                array('overview', 'Overview', 'Central operational summary', 'Open', 'chart', 'cs-ad-tone-orange'),
                array('portal', 'Portal', 'Customer portal administration', 'Open', 'monitor', 'cs-ad-tone-blue'),
                array('notifications', 'Notification Delivery Audit', 'Delivery status and failures', 'Review logs', 'mail', 'cs-ad-tone-green'),
                array('workers', 'Workers', 'Background jobs and execution history', 'Manage', 'cpu', 'cs-ad-tone-purple'),
                array('retention', 'Data Retention', 'Cleanup policies and maintenance', 'Manage', 'database', 'cs-ad-tone-purple'),
                array('audit', 'Audit', 'Administrative activity and changes', 'View logs', 'file', 'cs-ad-tone-amber'),
                array('health', 'System Health', 'System diagnostics', 'View health', 'heart', 'cs-ad-tone-rose'),
                array('security', 'Security', 'Customer Support security diagnostics', 'View security', 'shield', 'cs-ad-tone-blue')
            );
            $cardIcons = array(
                'chart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 19.5h14"/><path d="M7.5 16V10M12 16V6.5M16.5 16v-4"/></svg>',
                'monitor' => $icons['monitor'],
                'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7.5h16v10H4z"/><path d="m4.5 8 7.5 6 7.5-6"/><path d="m9 13.2 1.4 1.4 3.2-3.2"/></svg>',
                'cpu' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="1.5"/><path d="M9.5 3.5v3.5M14.5 3.5v3.5M9.5 17v3.5M14.5 17v3.5M3.5 9.5H7M3.5 14.5H7M17 9.5h3.5M17 14.5h3.5"/></svg>',
                'database' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><ellipse cx="12" cy="6.5" rx="7" ry="2.8"/><path d="M5 6.5v11c0 1.5 3.1 2.8 7 2.8s7-1.3 7-2.8v-11"/><path d="M5 12c0 1.5 3.1 2.8 7 2.8s7-1.3 7-2.8"/></svg>',
                'file' => $icons['file'],
                'heart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20s-7-4.4-7-9.2A3.8 3.8 0 0 1 12 8a3.8 3.8 0 0 1 7 2.8C19 15.6 12 20 12 20Z"/><path d="M8 12.2h2l1.2-2.2 2 4.2 1.2-2h1.6"/></svg>',
                'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3.5 5.5 6v6.2c0 4 2.7 7.2 6.5 8.3 3.8-1.1 6.5-4.3 6.5-8.3V6L12 3.5Z"/><path d="m9 12.1 2 2 4-4.2"/></svg>'
            );
            foreach ($cards as $card):
            ?>
                <a class="cs-ad-link" href="<?= esc($adminUrl($card[0])) ?>">
                    <div class="cs-ad-link-icon <?= esc($card[5]) ?>"><?= $cardIcons[$card[4]] ?></div>
                    <h2><?= esc($card[1]) ?></h2>
                    <p><?= esc($card[2]) ?></p>
                    <em><?= esc($card[3]) ?> →</em>
                </a>
            <?php endforeach; ?>
        </section>
    <?php else: ?>
    <a class="cs-ad-back" href="<?= esc(site_url('customer-support/administration')) ?>">← Back to Administration</a>
    <div class="cs-ad-content">
            <?php if ($section === 'overview'): ?>
                <div class="cs-ad-card">
                    <h2>System Status</h2>
                    <div class="cs-ad-grid">
                        <?php foreach ((isset($health['checks']) ? $health['checks'] : array()) as $check): ?>
                            <div>
                                <div class="cs-ad-pill <?= esc($statusClass($check['status'])) ?>"><?= esc($check['status']) ?></div>
                                <strong><?= esc($check['label']) ?></strong>
                                <div class="cs-ad-muted" style="font-size:.82rem"><?= esc($check['detail']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="cs-ad-card">
                    <h2>Features</h2>
                    <p class="cs-ad-muted">Feature toggles are changed in Settings. This view is read-only.</p>
                    <div class="cs-ad-grid">
                        <?php foreach ((isset($health['features']) ? $health['features'] : $features) as $key => $value): ?>
                            <div><?= esc($key) ?>: <?= esc(is_bool($value) ? ($value ? 'Enabled' : 'Disabled') : (string) $value) ?></div>
                        <?php endforeach; ?>
                    </div>
                    <p style="margin-top:12px"><a class="cs-an-btn" href="<?= esc(site_url('customer-support/settings/features')) ?>">Open Settings → Features</a></p>
                </div>
                <?php if (!empty($audit)): ?>
                <div class="cs-ad-card">
                    <h2>Recent Admin Activity</h2>
                    <table class="cs-ad-table">
                        <thead><tr><th>When</th><th>Who</th><th>Setting</th><th>Change</th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($audit, 0, 8) as $row): ?>
                            <tr>
                                <td><?= esc($row['changed_at']) ?></td>
                                <td><?= esc(isset($row['changed_by_factor_user_id']) ? $row['changed_by_factor_user_id'] : '') ?></td>
                                <td><?= esc($row['setting_group'] . '.' . $row['setting_key']) ?></td>
                                <td><?= esc((isset($row['old_value']) ? $row['old_value'] : '') . ' → ' . (isset($row['new_value']) ? $row['new_value'] : '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

            <?php elseif ($section === 'portal'): ?>
                <div class="cs-ad-card">
                    <h2>Portal</h2>
                    <form method="post" action="<?= esc(site_url('customer-support/administration/save')) ?>" class="cs-ad-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="setting_group" value="portal">
                        <label>Portal enabled
                            <select name="enabled" <?= $canManage ? '' : 'disabled' ?>>
                                <option value="1" <?= !empty($portal['enabled']) ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= empty($portal['enabled']) ? 'selected' : '' ?>>Disabled</option>
                            </select>
                        </label>
                        <label>Company tickets
                            <select name="company_tickets" <?= $canManage ? '' : 'disabled' ?>>
                                <option value="1" <?= !empty($portal['company_tickets']) ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= empty($portal['company_tickets']) ? 'selected' : '' ?>>Disabled</option>
                            </select>
                        </label>
                        <label>Customer attachments
                            <select name="attachments" <?= $canManage ? '' : 'disabled' ?>>
                                <option value="1" <?= !empty($portal['attachments']) ? 'selected' : '' ?>>Enabled</option>
                                <option value="0" <?= empty($portal['attachments']) ? 'selected' : '' ?>>Disabled</option>
                            </select>
                        </label>
                        <label style="grid-column:1/-1">Welcome text<textarea class="cs-ad-input" name="welcome" rows="3" <?= $canManage ? '' : 'disabled' ?>><?= esc(isset($portal['welcome']) ? $portal['welcome'] : '') ?></textarea></label>
                        <?php if ($canManage): ?>
                            <label style="grid-column:1/-1"><input type="checkbox" name="confirm_dangerous" value="1"> Confirm if disabling the portal</label>
                            <div><button class="cs-an-btn" type="submit">Save portal settings</button></div>
                        <?php endif; ?>
                    </form>
                </div>

            <?php elseif ($section === 'notifications'): ?>
                <?= view('CustomerSupport/pages/notification-audit', array(
                    'notificationDeliveries' => isset($notificationDeliveries) ? $notificationDeliveries : array(),
                    'notificationAuditFilters' => isset($notificationAuditFilters) ? $notificationAuditFilters : array(),
                    'notificationCatalog' => isset($notificationCatalog) ? $notificationCatalog : array()
                )) ?>

            <?php elseif ($section === 'workers'): ?>
                <div class="cs-ad-card">
                    <h2>Workers</h2>
                    <p class="cs-ad-muted">Cron remains a server task. These commands are shown for operators; the web UI does not edit crontab.</p>
                    <table class="cs-ad-table">
                        <thead><tr><th>Worker</th><th>Status</th><th>Last success</th><th>Schedule</th><th>Command</th><th></th></tr></thead>
                        <tbody id="csAdWorkerRows">
                        <?php if ($csAdJson !== ''): ?>
                            <tr><td colspan="6">Loading workers...</td></tr>
                        <?php endif; ?>
                        <?php if ($csAdJson === ''): foreach ($workers as $worker): ?>
                            <tr>
                                <td><?= esc($worker['name']) ?></td>
                                <td><span class="cs-ad-pill <?= esc($statusClass($worker['status'])) ?>"><?= esc($worker['status']) ?></span></td>
                                <td><?= esc($worker['last_success']) ?></td>
                                <td><?= esc($worker['schedule']) ?></td>
                                <td><code><?= esc($worker['command']) ?></code></td>
                                <td>
                                    <?php if ($canRun && !empty($worker['manual'])): ?>
                                        <form method="post" action="<?= esc(site_url('customer-support/administration/run-worker')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="worker_key" value="<?= esc($worker['key']) ?>">
                                            <button type="submit">Run now</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    <p style="margin-top:12px"><a class="cs-an-btn" href="<?= esc(site_url('customer-support/settings/workers')) ?>">Open Settings → Background Processing</a></p>
                </div>
                <div class="cs-ad-card">
                    <h2>Recent runs</h2>
                    <table class="cs-ad-table">
                        <thead><tr><th>Worker</th><th>Status</th><th>Started</th><th>Finished</th><th>Processed</th><th>Error</th></tr></thead>
                        <tbody id="csAdHistoryRows">
                        <?php if ($csAdJson !== ''): ?>
                            <tr><td colspan="6">Loading worker history...</td></tr>
                        <?php elseif (empty($history)): ?>
                            <tr><td colspan="6">No worker runs recorded.</td></tr>
                        <?php else: foreach ($history as $row): ?>
                            <tr>
                                <td><?= esc($row['worker_key']) ?></td>
                                <td><?= esc($row['status']) ?></td>
                                <td><?= esc($row['started_at']) ?></td>
                                <td><?= esc(isset($row['finished_at']) ? $row['finished_at'] : '') ?></td>
                                <td><?= esc($row['processed_count']) ?></td>
                                <td><?= esc(isset($row['error_summary']) ? $row['error_summary'] : '') ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php elseif ($section === 'retention'): ?>
                <div class="cs-ad-card">
                    <h2>Data retention</h2>
                    <p class="cs-ad-muted">Only operational logs are eligible. Tickets, replies, notes, attachments, SLA outcomes, CSAT responses and KB history are never deleted.</p>
                    <?php if ($canRetain): ?>
                    <form method="post" action="<?= esc(site_url('customer-support/administration/save')) ?>" class="cs-ad-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="setting_group" value="retention">
                        <?php if ($csAdJson !== ''): ?>
                            <div id="csAdRetentionFields">Loading retention settings...</div>
                        <?php else: foreach ($retention as $key => $value): ?>
                            <label><?= esc(str_replace('_', ' ', $key)) ?><input type="number" min="7" name="<?= esc($key) ?>" value="<?= esc($value) ?>"></label>
                        <?php endforeach; endif; ?>
                        <div><button class="cs-an-btn" type="submit">Save retention</button></div>
                    </form>
                    <form method="post" action="<?= esc(site_url('customer-support/administration/retention-preview')) ?>" style="margin-top:12px">
                        <?= csrf_field() ?>
                        <button type="submit">Dry-run</button>
                    </form>
                    <form method="post" action="<?= esc(site_url('customer-support/administration/retention-run')) ?>" style="margin-top:8px">
                        <?= csrf_field() ?>
                        <label><input type="checkbox" name="confirm_dangerous" value="1"> Confirm deletion of old approved logs</label>
                        <button type="submit">Run cleanup</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($preview): ?>
                        <table class="cs-ad-table" style="margin-top:12px">
                            <thead><tr><th>Table</th><th>Days</th><th>Would delete</th></tr></thead>
                            <tbody>
                            <?php foreach ($preview['items'] as $item): ?>
                                <tr><td><?= esc($item['table']) ?></td><td><?= esc($item['days']) ?></td><td><?= esc($item['count']) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

            <?php elseif ($section === 'audit'): ?>
                <div class="cs-ad-card">
                    <h2>Configuration audit</h2>
                    <form method="get" action="<?= esc(site_url('customer-support/administration')) ?>" class="cs-ad-form">
                        <input type="hidden" name="section" value="audit">
                        <label>Group<input name="group" value="<?= esc((string) (isset($_GET['group']) ? $_GET['group'] : '')) ?>"></label>
                        <label>User<input name="actor" value="<?= esc((string) (isset($_GET['actor']) ? $_GET['actor'] : '')) ?>"></label>
                        <label>From<input type="date" name="date_from" value="<?= esc((string) (isset($_GET['date_from']) ? $_GET['date_from'] : '')) ?>"></label>
                        <label>To<input type="date" name="date_to" value="<?= esc((string) (isset($_GET['date_to']) ? $_GET['date_to'] : '')) ?>"></label>
                        <div><button class="cs-an-btn" type="submit">Filter</button></div>
                    </form>
                    <table class="cs-ad-table" style="margin-top:12px">
                        <thead><tr><th>When</th><th>Who</th><th>Group</th><th>Setting</th><th>Old</th><th>New</th></tr></thead>
                        <tbody id="csAdAuditRows">
                        <?php if ($csAdJson !== ''): ?>
                            <tr><td colspan="6">Loading audit...</td></tr>
                        <?php elseif (empty($audit)): ?>
                            <tr><td colspan="6">No audit rows.</td></tr>
                        <?php else: foreach ($audit as $row): ?>
                            <tr>
                                <td><?= esc($row['changed_at']) ?></td>
                                <td><?= esc(isset($row['changed_by_factor_user_id']) ? $row['changed_by_factor_user_id'] : '') ?></td>
                                <td><?= esc($row['setting_group']) ?></td>
                                <td><?= esc($row['setting_key']) ?></td>
                                <td><?= esc($row['old_value']) ?></td>
                                <td><?= esc($row['new_value']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <div class="cs-ad-card">
                    <h2><?= $section === 'security' ? 'Security posture' : 'System Health' ?></h2>
                    <div id="csAdHealth">
                    <?php if ($csAdJson !== ''): ?>
                        <p>Loading health...</p>
                    <?php else: foreach ((isset($health['checks']) ? $health['checks'] : array()) as $check): ?>
                        <p><span class="cs-ad-pill <?= esc($statusClass($check['status'])) ?>"><?= esc($check['status']) ?></span> <strong><?= esc($check['label']) ?></strong> — <?= esc($check['detail']) ?></p>
                    <?php endforeach; endif; ?>
                    <?php if ($csAdJson === '' && $section === 'security' && !empty($health['security'])): ?>
                        <?php foreach ($health['security'] as $item): ?>
                            <p><span class="cs-ad-pill <?= esc($statusClass($item['status'])) ?>"><?= esc($item['status']) ?></span> <?= esc($item['label']) ?> — <?= esc($item['detail']) ?></p>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <?php if ($section === 'security' && !empty($health['permissions']['roles'])): ?>
                        <table class="cs-ad-table">
                            <thead><tr><th>Role</th><th>Permissions</th></tr></thead>
                            <tbody>
                            <?php foreach ($health['permissions']['roles'] as $role): ?>
                                <tr><td><?= esc($role['role_name']) ?></td><td><?= esc($role['permission_count']) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php if ($csAdJson !== ''): ?>
<div id="csAdCsrf" hidden><?= csrf_field() ?></div>
<script>
(function () {
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    document.querySelectorAll('.cs-ad-page button[type="submit"]').forEach(function (button) {
        if (button.form && (button.form.action.indexOf('run-worker') >= 0 || button.form.action.indexOf('retention-run') >= 0 || button.form.action.indexOf('/save') >= 0)) {
            button.disabled = true;
            button.setAttribute('data-ad-wait', '1');
        }
    });
    function enable() {
        document.querySelectorAll('[data-ad-wait]').forEach(function (button) { button.disabled = false; });
    }
    fetch(<?= json_encode($csAdJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                document.querySelectorAll('.cs-ad-kpi-value').forEach(function (node) { node.textContent = '\u2014'; });
                var note = document.createElement('p');
                note.textContent = (result.body && result.body.message) || 'Unable to load administration.';
                var page = document.querySelector('.cs-ad-page');
                if (page) page.insertBefore(note, page.firstChild);
                return;
            }
            var data = result.body.data;
            var dash = data.adminDashboard || {};
            document.querySelectorAll('.cs-ad-kpi').forEach(function (card) {
                var label = card.querySelector('span');
                var value = card.querySelector('.cs-ad-kpi-value');
                if (!label || !value) return;
                var key = label.textContent === 'Workers Running' ? 'workers' : (label.textContent === 'Last Audit Event' ? 'audit' : (label.textContent === 'Failed Notifications' ? 'failed' : 'portal'));
                var item = dash[key] || {};
                value.textContent = item.value == null || item.value === '' ? '\u2014' : String(item.value);
            });
            var csrf = document.getElementById('csAdCsrf') ? document.getElementById('csAdCsrf').innerHTML : '';
            var workers = document.getElementById('csAdWorkerRows');
            if (workers) {
                var rows = data.adminWorkers || [];
                workers.innerHTML = rows.length ? rows.map(function (worker) {
                    var run = data.canRunMaintenance && worker.manual
                        ? '<form method="post" action="<?= site_url('customer-support/administration/run-worker') ?>">' + csrf + '<input type="hidden" name="worker_key" value="' + text(worker.key || '') + '"><button type="submit">Run now</button></form>'
                        : '';
                    return '<tr><td>' + text(worker.name || '') + '</td><td>' + text(worker.status || '') + '</td><td>' + text(worker.last_success || '') + '</td><td>' + text(worker.schedule || '') + '</td><td><code>' + text(worker.command || '') + '</code></td><td>' + run + '</td></tr>';
                }).join('') : '<tr><td colspan="6">No workers are registered.</td></tr>';
            }
            var audit = document.getElementById('csAdAuditRows');
            if (audit) {
                var auditRows = data.adminAudit || [];
                audit.innerHTML = auditRows.length ? auditRows.map(function (row) {
                    return '<tr><td>' + text(row.changed_at || '') + '</td><td>' + text(row.changed_by_factor_user_id || '') + '</td><td>' + text(row.setting_group || '') + '</td><td>' + text(row.setting_key || '') + '</td><td>' + text(row.old_value || '') + '</td><td>' + text(row.new_value || '') + '</td></tr>';
                }).join('') : '<tr><td colspan="6">No audit rows.</td></tr>';
            }
            var deliveries = document.getElementById('csAdDeliveryRows');
            if (deliveries) {
                var items = data.notificationDeliveries || [];
                deliveries.innerHTML = items.length ? items.map(function (row) {
                    return '<tr><td>' + text(row.title || '') + '</td><td>' + text(row.type || '') + '</td><td>' + text(row.recipient_person_id || '') + '</td><td>' + text(row.channel || '') + '</td><td>' + text(row.status || '') + '</td><td>' + text(row.created_at || '') + '</td><td>' + text(row.sent_at || row.failed_at || row.queued_at || '') + '</td><td>' + text(row.attempts || '') + '</td><td>' + text(row.summary || row.error_message || '') + '</td></tr>';
                }).join('') : '<tr><td colspan="9">No delivery rows yet.</td></tr>';
            }
            var portal = data.portalSettings || {};
            ['enabled', 'company_tickets', 'attachments'].forEach(function (name) {
                var field = document.querySelector('form [name="' + name + '"]');
                if (field && portal[name] != null) field.value = String(portal[name]) === '0' || portal[name] === false || portal[name] === 0 ? '0' : '1';
            });
            var welcome = document.querySelector('textarea[name="welcome"]');
            if (welcome && portal.welcome != null) welcome.value = portal.welcome;
            var history = document.getElementById('csAdHistoryRows');
            if (history) {
                var runs = data.adminWorkerHistory || [];
                history.innerHTML = runs.length ? runs.map(function (row) {
                    return '<tr><td>' + text(row.worker_key || '') + '</td><td>' + text(row.status || '') + '</td><td>' + text(row.started_at || '') + '</td><td>' + text(row.finished_at || '') + '</td><td>' + text(row.processed_count || '') + '</td><td>' + text(row.error_summary || '') + '</td></tr>';
                }).join('') : '<tr><td colspan="6">No worker runs recorded.</td></tr>';
            }
            var healthHost = document.getElementById('csAdHealth');
            if (healthHost) {
                var health = data.adminHealth || {};
                var pill = function (status) {
                    var key = String(status || '').toLowerCase();
                    var kind = (key === 'healthy' || key === 'enabled') ? 'ok' : ((key === 'disabled' || key === 'not configured') ? 'off' : ((key === 'warning' || key === 'stale' || key === 'never run') ? 'warn' : 'err'));
                    return '<span class="cs-ad-pill ' + kind + '">' + text(status || '') + '</span>';
                };
                var healthHtml = (health.checks || []).map(function (check) {
                    return '<p>' + pill(check.status) + ' <strong>' + text(check.label || '') + '</strong> \u2014 ' + text(check.detail || '') + '</p>';
                }).join('');
                (health.security || []).forEach(function (item) {
                    healthHtml += '<p>' + pill(item.status) + ' ' + text(item.label || '') + ' \u2014 ' + text(item.detail || '') + '</p>';
                });
                var roles = health.permissions && health.permissions.roles ? health.permissions.roles : [];
                if (roles.length) {
                    healthHtml += '<table class="cs-ad-table"><thead><tr><th>Role</th><th>Permissions</th></tr></thead><tbody>' + roles.map(function (role) {
                        return '<tr><td>' + text(role.role_name || '') + '</td><td>' + text(role.permission_count || '') + '</td></tr>';
                    }).join('') + '</tbody></table>';
                }
                healthHost.innerHTML = healthHtml || '<p>No health checks were returned.</p>';
            }
            var retentionHost = document.getElementById('csAdRetentionFields');
            if (retentionHost) {
                var retention = data.retentionSettings || {};
                var keys = Object.keys(retention);
                retentionHost.outerHTML = keys.length ? keys.map(function (key) {
                    return '<label>' + text(key.replace(/_/g, ' ')) + '<input type="number" min="7" name="' + text(key) + '" value="' + text(retention[key]) + '"></label>';
                }).join('') : '<p>No retention settings are stored.</p>';
            }
            enable();
        })
        .catch(function () {
            document.querySelectorAll('.cs-ad-kpi-value').forEach(function (node) { node.textContent = '\u2014'; });
        });
})();
</script>
<?php endif; ?>
