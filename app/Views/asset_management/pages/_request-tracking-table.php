<?php
$amsTrackingMode = $amsTrackingMode ?? 'default';
$isFinanceTrack = $amsTrackingMode === 'finance';
?>
<div class="ams-ent-toolbar" role="search">
    <label class="ams-search"><span data-icon="search"></span><input type="search" data-track-search placeholder="<?= $isFinanceTrack ? 'Search FIN-DIG, product or requester' : 'Search request, employee or asset' ?>" aria-label="Search requests"></label>
    <select data-track-status aria-label="<?= $isFinanceTrack ? 'Finance status' : 'Request status' ?>">
        <option value="">All statuses</option>
        <option value="submitted">Submitted</option>
        <option value="processing">Processing</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
        <option value="cancelled">Cancelled</option>
        <option value="completed">Completed</option>
    </select>
    <select data-track-approval aria-label="<?= $isFinanceTrack ? 'Finance approval' : 'Approval status' ?>">
        <option value="">All approvals</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
    </select>
    <div class="ams-ent-toolbar-actions">
        <button type="button" class="ams-btn ams-btn-secondary" data-track-refresh><span data-icon="refresh-cw"></span>Refresh</button>
    </div>
</div>
<div class="ams-ent-table-wrap">
    <table>
        <thead>
            <tr>
                <th>Request</th>
                <th>Requested by</th>
                <th>Asset</th>
                <th>Submitted</th>
                <th><?= $isFinanceTrack ? 'AMS handoff' : 'AMS Approval' ?></th>
                <th><?= $isFinanceTrack ? 'Finance status' : 'Request status' ?></th>
                <th>Live status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody data-track-rows>
            <tr>
                <td colspan="8" class="ams-empty-state">
                    <strong>Loading requests…</strong>
                    <span>Fetching routed requests from ERP.</span>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<footer class="ams-ent-table-footer">
    <span data-track-count>0 requests</span>
    <div class="ams-pager" data-track-pager></div>
</footer>
