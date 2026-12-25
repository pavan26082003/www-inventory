<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php


$logs = array();
if (isset($audit_rows) && is_array($audit_rows)) {
    foreach ($audit_rows as $row) {
        $logs[] = array(
            'time' => (string) ($row['created_at'] ?? $row['event_time'] ?? $row['updated_at'] ?? ''),
            'user' => (string) ($row['user_name'] ?? $row['created_by_name'] ?? 'System'),
            'action' => (string) ($row['action'] ?? $row['event_type'] ?? 'activity'),
            'doc' => (string) ($row['document_no'] ?? $row['document_title'] ?? (!empty($row['document_id']) ? ('Document #' . (string) $row['document_id']) : '—')),
            'module' => (string) ($row['module_name'] ?? $row['module'] ?? 'DMS'),
            'ref' => (string) ($row['reference_no'] ?? $row['document_id'] ?? $row['id'] ?? ''),
            'status' => (string) ($row['status'] ?? 'Success'),
            'severity' => (string) ($row['severity'] ?? 'info'),
            'description' => (string) ($row['description'] ?? $row['action_reason'] ?? ''),
            'source' => (string) ($row['event_source'] ?? 'dms_audit_logs'),
        );
    }
} elseif (isset($demo['audit_logs']) && is_array($demo['audit_logs'])) {
    $logs = $demo['audit_logs'];
}
$stats = isset($audit_stats) && is_array($audit_stats) ? $audit_stats : array();
$totalEvents = (int) ($stats['total_events'] ?? count($logs));
$success = (int) ($stats['success'] ?? 0);
$failed = (int) ($stats['failed'] ?? 0);
$successRate = $totalEvents > 0 ? round(($success / max(1, $totalEvents)) * 100) : 0;
$uniqueUsers = array();
foreach ($logs as $log) { $uniqueUsers[(string) ($log['user'] ?? 'System')] = true; }
?>
<section class="dms-page" data-dms-page="audit-logs">
<?= $dmsUi->pageHeader('Governance', 'Audit Logs', 'Centralized audit trail for uploads, previews, downloads, metadata edits, version updates, trash/restore, access denials, permission changes, and module exchange events.', '<button type="button" class="dms-btn dms-btn-ghost" data-dms-audit-refresh>Refresh</button><button type="button" class="dms-btn dms-btn-ghost" data-dms-export data-dms-export-filename="audit-logs.csv">Export CSV</button>'); ?>

<div class="dms-kpi-grid" style="grid-template-columns:repeat(4,1fr);">
    <div class="dms-kpi-card">
        <div class="dms-kpi-card-label">Events</div>
        <div class="dms-kpi-card-value" data-dms-audit-kpi="events"><?= $dmsUi->escape((string) $totalEvents); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--success">
        <div class="dms-kpi-card-label">Success Rate</div>
        <div class="dms-kpi-card-value" data-dms-audit-kpi="success-rate"><?= $dmsUi->escape((string) $successRate); ?>%</div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--warning">
        <div class="dms-kpi-card-label">Failed / Denied</div>
        <div class="dms-kpi-card-value" data-dms-audit-kpi="failed"><?= $dmsUi->escape((string) $failed); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--info">
        <div class="dms-kpi-card-label">Unique Users</div>
        <div class="dms-kpi-card-value" data-dms-audit-kpi="users"><?= $dmsUi->escape((string) count($uniqueUsers)); ?></div>
    </div>
</div>

<div class="dms-section-card">
    <div class="dms-filter-bar">
        <input type="search" class="dms-input" placeholder="Search document no, user, action, module…" data-dms-filter="search">
        <select class="dms-select" data-dms-filter="action">
            <option value="">All actions</option>
            <?php $actions = array(); foreach ($logs as $log) { if (!in_array($log['action'], $actions, true)) { $actions[] = $log['action']; } } sort($actions); foreach ($actions as $act): ?>
            <option value="<?= $dmsUi->escape($act); ?>"><?= $dmsUi->escape($act); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="dms-select" data-dms-filter="user">
            <option value="">All users</option>
            <?php $users = array_keys($uniqueUsers); sort($users); foreach ($users as $u): ?>
            <option value="<?= $dmsUi->escape($u); ?>"><?= $dmsUi->escape($u); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="dms-select" data-dms-filter="module">
            <option value="">All modules</option>
            <?php $modules = array(); foreach ($logs as $log) { if (!in_array($log['module'], $modules, true)) { $modules[] = $log['module']; } } sort($modules); foreach ($modules as $mod): ?>
            <option value="<?= $dmsUi->escape($mod); ?>"><?= $dmsUi->escape($mod); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="dms-select" data-dms-filter="severity" aria-label="Filter by severity"><option value="">All severity</option><option value="info">Info</option><option value="warning">Warning</option><option value="critical">Critical</option></select>
        <input type="number" class="dms-input" placeholder="Document ID" data-dms-filter="document_id" aria-label="Document ID">
        <input type="date" class="dms-input" data-dms-filter="date-from" aria-label="From date">
        <input type="date" class="dms-input" data-dms-filter="date-to" aria-label="To date">
        <button type="button" class="dms-btn dms-btn-ghost" data-dms-filter="reset">Reset</button>
    </div>
    <div class="dms-section-card-body is-flush">
        <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack" data-dms-table="audit">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Document</th>
                        <th>Module</th>
                        <th>Reference</th>
                        <th>Status</th>
                        <th>Source</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody data-dms-audit-body>
                    <?php foreach ($logs as $log): ?>
                    <tr data-action="<?= $dmsUi->escape($log['action']); ?>"
                        data-user="<?= $dmsUi->escape($log['user']); ?>"
                        data-module="<?= $dmsUi->escape($log['module']); ?>"
                        data-severity="<?= $dmsUi->escape(isset($log['severity']) ? $log['severity'] : ''); ?>">
                        <td data-label="Time"><?= $dmsUi->escape($log['time']); ?></td>
                        <td data-label="User"><?= $dmsUi->escape($log['user']); ?></td>
                        <td data-label="Action"><strong><?= $dmsUi->escape($log['action']); ?></strong></td>
                        <td data-label="Document"><?= $dmsUi->escape($log['doc']); ?></td>
                        <td data-label="Module"><?= $dmsUi->escape($log['module']); ?></td>
                        <td data-label="Reference"><?= $dmsUi->escape($log['ref']); ?></td>
                        <td data-label="Status"><?= $dmsUi->chip($log['status']); ?></td>
                        <td data-label="Source" style="font-size:12px;color:var(--dms-text-muted);"><?= $dmsUi->escape($log['source']); ?></td>
                        <td data-label="Details" style="max-width:360px;color:var(--dms-text-muted);font-size:12px;"><?= $dmsUi->escape(isset($log['description']) ? $log['description'] : ''); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($logs)): ?>
                    <tr><td colspan="9" class="dms-empty-hint">No audit events are visible for the current company and permissions.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div style="padding:12px 16px;border-top:1px solid var(--dms-border-soft);font-size:12px;color:var(--dms-text-muted);" data-dms-audit-count>
            Showing <?= $dmsUi->escape((string) count($logs)); ?> most recent events
        </div>
    </div>
</div>
</section>
