<?php
$csNtJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$tab = isset($notificationTab) ? (string) $notificationTab : (isset($_GET['tab']) ? (string) $_GET['tab'] : 'all');
$rows = isset($notifications) && is_array($notifications) ? $notifications : array();
$q = isset($notificationQuery) ? (string) $notificationQuery : '';
$unread = isset($notificationUnread) ? (int) $notificationUnread : 0;
$canAdmin = !empty($notificationCanAdmin);
$tabs = array(
    'all' => 'All',
    'unread' => 'Unread',
    'TICKET' => 'Tickets',
    'SLA' => 'SLA',
    'MENTION' => 'Mentions',
    'CSAT' => 'CSAT',
    'AUTOMATION' => 'System'
);
?>
<style>
.cs-nt-wrap{width:100%}
.cs-nt-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.cs-nt-title{margin:0;font-size:1.45rem;color:var(--cs-text)}
.cs-nt-sub{color:var(--cs-text-muted);margin-top:4px}
.cs-nt-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.cs-nt-tab{
    display:inline-flex;align-items:center;padding:8px 14px;border-radius:999px;
    background:#e8edf5;color:#334155;text-decoration:none;font-weight:600;font-size:.86rem;
    border:1px solid transparent;transition:background .15s ease,color .15s ease,box-shadow .15s ease
}
.cs-nt-tab:hover{background:#d7deea;color:#1e293b;text-decoration:none}
.cs-nt-tab.active{background:var(--cs-brand);color:#fff;box-shadow:0 2px 8px var(--cs-brand-ring)}
.cs-nt-tab.active:hover{background:var(--cs-brand-strong);color:#fff}
.cs-nt-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:12px}
.cs-nt-search{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.cs-nt-search input[type="search"]{
    flex:1 1 220px;min-width:180px;padding:10px 12px;border:1px solid #d0d7e2;border-radius:10px;
    font-size:.9rem;color:var(--cs-text);background:var(--cs-surface);outline:none
}
.cs-nt-search input[type="search"]:focus{border-color:var(--cs-brand);box-shadow:0 0 0 3px var(--cs-brand-ring)}
.cs-nt-row{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding:12px 0;border-bottom:1px solid #edf0f4}
.cs-nt-row:last-child{border-bottom:0}
.cs-nt-row.unread{background:#f8fafc;border-radius:12px;padding:12px;border:1px solid #eef2f7}
.cs-nt-meta{color:var(--cs-text-muted);font-size:.8rem;margin-top:4px}
.cs-nt-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.cs-nt-actions form{margin:0;display:inline-flex}
/* Scoped buttons — only this page; does not change Analytics cs-an-btn globally */
.cs-nt-wrap .cs-nt-btn,
.cs-nt-wrap a.cs-nt-btn,
.cs-nt-wrap button.cs-nt-btn{
    display:inline-flex;align-items:center;justify-content:center;gap:6px;
    padding:9px 14px;border-radius:10px;border:1px solid transparent;
    background:var(--cs-brand);color:#fff;text-decoration:none;font-size:.86rem;font-weight:600;
    line-height:1.2;cursor:pointer;box-shadow:0 1px 2px rgba(15,23,42,.08);
    transition:background .15s ease,border-color .15s ease,color .15s ease,box-shadow .15s ease,transform .1s ease
}
.cs-nt-wrap .cs-nt-btn:hover,
.cs-nt-wrap a.cs-nt-btn:hover,
.cs-nt-wrap button.cs-nt-btn:hover{
    background:var(--cs-brand-strong);color:#fff;text-decoration:none;box-shadow:0 4px 12px var(--cs-brand-ring)
}
.cs-nt-wrap .cs-nt-btn:active{transform:translateY(1px)}
.cs-nt-wrap .cs-nt-btn.ghost,
.cs-nt-wrap a.cs-nt-btn.ghost,
.cs-nt-wrap button.cs-nt-btn.ghost{
    background:var(--cs-brand-soft);color:var(--cs-brand-deep);border-color:var(--cs-brand-soft-2);box-shadow:none
}
.cs-nt-wrap .cs-nt-btn.ghost:hover,
.cs-nt-wrap a.cs-nt-btn.ghost:hover,
.cs-nt-wrap button.cs-nt-btn.ghost:hover{
    background:#e0e7ff;color:#312e81;border-color:var(--cs-brand-soft-2);box-shadow:none
}
.cs-nt-wrap .cs-nt-btn.soft,
.cs-nt-wrap a.cs-nt-btn.soft,
.cs-nt-wrap button.cs-nt-btn.soft{
    background:var(--cs-surface);color:#334155;border-color:#cbd5e1;box-shadow:none
}
.cs-nt-wrap .cs-nt-btn.soft:hover,
.cs-nt-wrap a.cs-nt-btn.soft:hover,
.cs-nt-wrap button.cs-nt-btn.soft:hover{
    background:#f8fafc;color:var(--cs-text);border-color:#94a3b8
}

/* Dark theme: keep contrast readable (unread rows must not stay white) */
html[data-cs-theme="dark"] .cs-nt-title{color:var(--cs-text,#e8eefc)}
html[data-cs-theme="dark"] .cs-nt-sub,
html[data-cs-theme="dark"] .cs-nt-meta{color:var(--cs-text-muted,#9aa8c2)}
html[data-cs-theme="dark"] .cs-nt-card{
    background:var(--cs-surface,#151b28)!important;
    border-color:var(--cs-border,#2a3347)!important;
    color:var(--cs-text,#e8eefc)
}
html[data-cs-theme="dark"] .cs-nt-row{border-bottom-color:var(--cs-border-soft,#243049)}
html[data-cs-theme="dark"] .cs-nt-row.unread{
    background:rgba(99,102,241,.14)!important;
    border-color:rgba(165,180,252,.28)!important;
    color:var(--cs-text,#e8eefc)
}
html[data-cs-theme="dark"] .cs-nt-row.unread :is(strong,div,span){
    color:inherit
}
html[data-cs-theme="dark"] .cs-nt-row.unread .cs-nt-meta{color:var(--cs-text-muted,#9aa8c2)}
html[data-cs-theme="dark"] .cs-nt-tab{
    background:var(--cs-surface-2,#1c2436);
    color:var(--cs-text,#e8eefc);
    border-color:var(--cs-border,#2a3347)
}
html[data-cs-theme="dark"] .cs-nt-tab:hover{background:var(--cs-surface-3,#243049);color:#fff}
html[data-cs-theme="dark"] .cs-nt-tab.active{background:var(--cs-brand);color:#fff}
html[data-cs-theme="dark"] .cs-nt-search input[type="search"]{
    background:var(--cs-surface-2,#1c2436);
    border-color:var(--cs-border,#2a3347);
    color:var(--cs-text,#e8eefc)
}
html[data-cs-theme="dark"] .cs-nt-wrap .cs-nt-btn.ghost,
html[data-cs-theme="dark"] .cs-nt-wrap a.cs-nt-btn.ghost,
html[data-cs-theme="dark"] .cs-nt-wrap button.cs-nt-btn.ghost{
    background:rgba(99,102,241,.16);
    color:var(--cs-brand-soft-2);
    border-color:rgba(165,180,252,.35)
}
html[data-cs-theme="dark"] .cs-nt-wrap .cs-nt-btn.ghost:hover,
html[data-cs-theme="dark"] .cs-nt-wrap a.cs-nt-btn.ghost:hover,
html[data-cs-theme="dark"] .cs-nt-wrap button.cs-nt-btn.ghost:hover{
    background:rgba(99,102,241,.28);
    color:#e0e7ff;
    border-color:rgba(165,180,252,.55)
}
html[data-cs-theme="dark"] .cs-nt-wrap .cs-nt-btn.soft,
html[data-cs-theme="dark"] .cs-nt-wrap a.cs-nt-btn.soft,
html[data-cs-theme="dark"] .cs-nt-wrap button.cs-nt-btn.soft{
    background:var(--cs-surface-2,#1c2436);
    color:var(--cs-text,#e8eefc);
    border-color:var(--cs-border-strong,#3b4660)
}
html[data-cs-theme="dark"] .cs-nt-wrap .cs-nt-btn.soft:hover,
html[data-cs-theme="dark"] .cs-nt-wrap a.cs-nt-btn.soft:hover,
html[data-cs-theme="dark"] .cs-nt-wrap button.cs-nt-btn.soft:hover{
    background:var(--cs-surface-3,#243049);
    color:#fff;
    border-color:var(--cs-text-muted)
}
</style>
<div class="cs-nt-wrap">
    <div class="cs-nt-head">
        <div>
            <h1 class="cs-nt-title">Notifications</h1>
            <div class="cs-nt-sub" id="csNtUnread"><?= $csNtJson !== '' ? 'Loading notifications...' : ((int) $unread . ' unread for you only.') ?></div>
        </div>
        <div class="cs-nt-actions">
            <form method="post" action="<?= site_url('customer-support/notifications/read-all') ?>">
                <?= csrf_field() ?>
                <button class="cs-nt-btn" type="submit">Mark all read</button>
            </form>
        </div>
    </div>

    <div class="cs-nt-tabs">
        <?php foreach ($tabs as $key => $label): ?>
            <a class="cs-nt-tab <?= $tab === $key ? 'active' : '' ?>" href="<?= site_url('customer-support/notifications?tab=' . rawurlencode($key)) ?>"><?= esc($label) ?></a>
        <?php endforeach; ?>
    </div>

    <form class="cs-nt-card cs-nt-search" method="get" action="<?= site_url('customer-support/notifications') ?>">
        <input type="hidden" name="tab" value="<?= esc($tab) ?>">
        <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Search title, message or ticket">
        <button class="cs-nt-btn" type="submit">Search</button>
    </form>

    <div class="cs-nt-card" id="csNtRows">
        <?php if ($csNtJson !== ''): ?>
            <p class="cs-nt-sub">Loading notifications...</p>
        <?php elseif (empty($rows)): ?>
            <p class="cs-nt-sub">No notifications in this view.</p>
        <?php else: foreach ($rows as $row): ?>
            <div class="cs-nt-row <?= empty($row['is_read']) ? 'unread' : '' ?>">
                <div>
                    <strong><?= esc($row['title']) ?></strong>
                    <div><?= esc($row['message']) ?></div>
                    <div class="cs-nt-meta"><?= esc(isset($row['ticket_number']) ? $row['ticket_number'] : '') ?> · <?= esc($row['created_at']) ?> · <?= esc($row['priority']) ?></div>
                </div>
                <div class="cs-nt-actions">
                    <a class="cs-nt-btn" href="<?= site_url('customer-support/notifications/' . (int) $row['id'] . '/open') ?>">Open</a>
                    <?php if (!empty($row['is_read'])): ?>
                        <form method="post" action="<?= site_url('customer-support/notifications/' . (int) $row['id'] . '/unread') ?>"><?= csrf_field() ?><button class="cs-nt-btn soft" type="submit">Unread</button></form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php if ($csNtJson !== ''): ?>
<div id="csNtCsrf" hidden><?= csrf_field() ?></div>
<script>
(function () {
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    var csrf = document.getElementById('csNtCsrf') ? document.getElementById('csNtCsrf').innerHTML : '';
    fetch(<?= json_encode($csNtJson) ?>, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'}).then(function (response) {
        return response.json().then(function (body) {
            if (!response.ok || !body.success) throw new Error((body && body.message) || 'Unable to load notifications.');
            return body.data || {};
        });
    }).then(function (data) {
        var unread = document.getElementById('csNtUnread');
        if (unread) unread.textContent = (data.notificationUnread == null ? '\u2014' : String(data.notificationUnread)) + ' unread for you only.';
        var host = document.getElementById('csNtRows');
        var rows = data.notifications || [];
        if (!host) return;
        host.innerHTML = rows.length ? rows.map(function (row) {
            var unreadForm = row.is_read ? '<form method="post" action="<?= site_url('customer-support/notifications') ?>/' + (parseInt(row.id, 10) || 0) + '/unread">' + csrf + '<button class="cs-nt-btn soft" type="submit">Unread</button></form>' : '';
            return '<div class="cs-nt-row' + (row.is_read ? '' : ' unread') + '"><div><strong>' + text(row.title || '') + '</strong><div>' + text(row.message || '') + '</div><div class="cs-nt-meta">' + text(row.ticket_number || '') + ' | ' + text(row.created_at || '') + ' | ' + text(row.priority || '') + '</div></div><div class="cs-nt-actions"><a class="cs-nt-btn" href="<?= site_url('customer-support/notifications') ?>/' + (parseInt(row.id, 10) || 0) + '/open">Open</a>' + unreadForm + '</div></div>';
        }).join('') : '<p class="cs-nt-sub">No notifications in this view.</p>';
    }).catch(function (error) {
        var unread = document.getElementById('csNtUnread');
        if (unread) unread.textContent = '\u2014';
        var host = document.getElementById('csNtRows');
        if (host) host.textContent = error.message || 'Unable to load notifications.';
    });
})();
</script>
<?php endif; ?>
