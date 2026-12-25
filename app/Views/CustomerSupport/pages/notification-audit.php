<?php
$rows = isset($notificationDeliveries) && is_array($notificationDeliveries) ? $notificationDeliveries : array();
$filters = isset($notificationAuditFilters) && is_array($notificationAuditFilters) ? $notificationAuditFilters : array();
$catalog = isset($notificationCatalog) && is_array($notificationCatalog) ? $notificationCatalog : array();
$selected = function ($key, $value) use ($filters) {
    return isset($filters[$key]) && (string) $filters[$key] === (string) $value ? 'selected' : '';
};
?>
<style>
.cs-na-wrap{width:100%;min-width:0}
.cs-na-head{margin-bottom:12px}
.cs-na-card{background:var(--cs-surface,#fff);border:1px solid var(--cs-border,#dfe5ee);border-radius:var(--cs-radius-lg,16px);padding:16px;color:var(--cs-text,#0f172a)}
.cs-na-filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.cs-na-filters select,.cs-na-filters input{min-width:0;max-width:100%;padding:8px 10px;border:1px solid var(--cs-border,#dfe5ee);border-radius:10px;background:var(--cs-surface,#fff);color:var(--cs-text,#0f172a);font:inherit}
.cs-na-table{width:100%;border-collapse:collapse}
.cs-na-table th,.cs-na-table td{padding:9px 8px;border-bottom:1px solid var(--cs-border-soft,#edf0f4);text-align:left;font-size:.88rem;vertical-align:top}
.cs-na-scroll{overflow:auto}
.cs-na-wrap .cs-na-btn,.cs-na-wrap button.cs-na-btn{display:inline-flex;align-items:center;justify-content:center;padding:9px 14px;border-radius:10px;border:1px solid transparent;background:var(--cs-brand,var(--cs-brand));color:#fff;font-size:.86rem;font-weight:600;cursor:pointer}
</style>
<div class="cs-na-wrap">
    <div class="cs-na-head">
        <h2 style="margin:0">Notification Delivery Audit</h2>
        <p style="color:var(--cs-text-subtle,var(--cs-text-muted));margin:8px 0 0">Delivery records for this support brand. SMTP credentials are never shown.</p>
    </div>
    <div class="cs-na-card">
        <form class="cs-na-filters" method="get" action="<?= esc(site_url('customer-support/administration')) ?>">
            <input type="hidden" name="section" value="notifications">
            <select name="channel" aria-label="Channel">
                <option value="">All channels</option>
                <option value="in_app" <?= $selected('channel', 'in_app') ?>>In-app</option>
                <option value="email" <?= $selected('channel', 'email') ?>>Email</option>
            </select>
            <select name="status" aria-label="Status">
                <option value="">All statuses</option>
                <option value="DELIVERED" <?= $selected('status', 'DELIVERED') ?>>Delivered</option>
                <option value="QUEUED" <?= $selected('status', 'QUEUED') ?>>Queued</option>
                <option value="PENDING" <?= $selected('status', 'PENDING') ?>>Pending</option>
                <option value="FAILED" <?= $selected('status', 'FAILED') ?>>Failed</option>
                <option value="SKIPPED" <?= $selected('status', 'SKIPPED') ?>>Skipped</option>
            </select>
            <select name="event" aria-label="Event">
                <option value="">All events</option>
                <?php foreach ($catalog as $eventKey => $meta): ?>
                    <option value="<?= esc($eventKey) ?>" <?= $selected('event', $eventKey) ?>><?= esc(isset($meta['label']) ? $meta['label'] : $eventKey) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="recipient" min="1" placeholder="Recipient id" aria-label="Recipient" value="<?= esc(isset($filters['recipient']) ? $filters['recipient'] : '') ?>">
            <input type="date" name="date_from" aria-label="From" value="<?= esc(isset($filters['date_from']) ? $filters['date_from'] : '') ?>">
            <input type="date" name="date_to" aria-label="To" value="<?= esc(isset($filters['date_to']) ? $filters['date_to'] : '') ?>">
            <input type="search" name="q" placeholder="Search" aria-label="Search" value="<?= esc(isset($filters['q']) ? $filters['q'] : '') ?>">
            <button class="cs-na-btn" type="submit">Filter</button>
        </form>
        <div class="cs-na-scroll">
            <table class="cs-na-table">
                <thead>
                    <tr>
                        <th>Notification</th>
                        <th>Event</th>
                        <th>Recipient</th>
                        <th>Channel</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Sent / Failed</th>
                        <th>Attempts</th>
                        <th>Summary</th>
                    </tr>
                </thead>
                <tbody id="csAdDeliveryRows">
                <?php if (!empty($csAdJson)): ?>
                    <tr><td colspan="9">Loading deliveries...</td></tr>
                <?php elseif (empty($rows)): ?>
                    <tr><td colspan="9">No delivery rows yet.</td></tr>
                <?php else: foreach ($rows as $row): ?>
                    <tr>
                        <td><?= esc(isset($row['title']) ? $row['title'] : '') ?><div style="color:var(--cs-text-subtle,var(--cs-text-muted))"><?= esc(isset($row['ticket_number']) ? $row['ticket_number'] : '') ?></div></td>
                        <td><?= esc(isset($row['type']) ? $row['type'] : '') ?></td>
                        <td><?= esc(isset($row['recipient_person_id']) ? $row['recipient_person_id'] : '') ?></td>
                        <td><?= esc(isset($row['channel']) ? $row['channel'] : '') ?></td>
                        <td><?= esc(isset($row['status']) ? $row['status'] : '') ?></td>
                        <td><?= esc(isset($row['created_at']) ? $row['created_at'] : '') ?></td>
                        <td><?= esc(!empty($row['sent_at']) ? $row['sent_at'] : (isset($row['failed_at']) ? $row['failed_at'] : (isset($row['queued_at']) ? $row['queued_at'] : ''))) ?></td>
                        <td><?= esc(isset($row['attempt_count']) ? $row['attempt_count'] : '') ?></td>
                        <td><?= esc(isset($row['last_error']) ? $row['last_error'] : '') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
