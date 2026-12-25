<?php
$ws = isset($workspace) && is_array($workspace) ? $workspace : array();
$queue = isset($ws['queue']) ? $ws['queue'] : array();
$unread = isset($ws['unread']) ? $ws['unread'] : array();
$mentions = isset($ws['mentions']) ? $ws['mentions'] : array();
$sla = isset($ws['sla_risk']) ? $ws['sla_risk'] : array();
$waiting = isset($ws['waiting']) ? $ws['waiting'] : array();
$following = isset($ws['following']) ? $ws['following'] : array();
$recent = isset($ws['recent']) ? $ws['recent'] : array();
$views = isset($ws['favorite_views']) ? $ws['favorite_views'] : array();
$macros = isset($ws['favorite_macros']) ? $ws['favorite_macros'] : array();
$recentMacros = isset($ws['recent_macros']) ? $ws['recent_macros'] : array();
$csMyWorkJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';

$ticketUrl = function ($number) {
    return site_url('customer-support/tickets/' . rawurlencode((string) $number));
};
$rowHtml = function ($row) use ($ticketUrl) {
    $number = isset($row['ticket_number']) ? $row['ticket_number'] : '';
    $subject = isset($row['subject']) ? $row['subject'] : '';
    $status = isset($row['status']) ? $row['status'] : '';
    $priority = isset($row['priority']) ? $row['priority'] : '';
    return '<tr><td><a href="' . esc($ticketUrl($number)) . '">' . esc($number) . '</a></td><td>' . esc($subject) . '</td><td>' . esc($status) . '</td><td>' . esc($priority) . '</td></tr>';
};
?>
<style>
.cs-mw-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin-bottom:14px}
.cs-mw-kpi{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:14px;padding:12px}
.cs-mw-kpi span{display:block;color:var(--cs-text-muted);font-size:.75rem;text-transform:uppercase}
.cs-mw-kpi strong{font-size:1.4rem}
.cs-mw-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:14px}
@media (max-width:980px){.cs-mw-grid{grid-template-columns:1fr}}
.cs-mw-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:14px}
.cs-mw-table{width:100%;border-collapse:collapse}
.cs-mw-table th,.cs-mw-table td{padding:8px;border-bottom:1px solid #edf0f4;text-align:left;font-size:.86rem}
.cs-mw-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 16px}
.cs-mw-wrap .cs-mw-btn,
.cs-mw-wrap a.cs-mw-btn{
    display:inline-flex;align-items:center;justify-content:center;
    padding:9px 14px;border-radius:10px;border:1px solid transparent;
    background:var(--cs-brand);color:#fff;text-decoration:none;font-size:.86rem;font-weight:600;
    line-height:1.2;cursor:pointer;box-shadow:0 1px 2px rgba(15,23,42,.08);
    transition:background .15s ease,border-color .15s ease,color .15s ease,box-shadow .15s ease
}
.cs-mw-wrap .cs-mw-btn:hover,
.cs-mw-wrap a.cs-mw-btn:hover{background:var(--cs-brand-strong);color:#fff;text-decoration:none;box-shadow:0 4px 12px var(--cs-brand-ring)}
.cs-mw-wrap .cs-mw-btn.ghost,
.cs-mw-wrap a.cs-mw-btn.ghost{background:var(--cs-brand-soft);color:var(--cs-brand-deep);border-color:var(--cs-brand-soft-2);box-shadow:none}
.cs-mw-wrap .cs-mw-btn.ghost:hover,
.cs-mw-wrap a.cs-mw-btn.ghost:hover{background:#e0e7ff;color:#312e81;border-color:var(--cs-brand-soft-2)}
</style>
<div class="cs-mw-wrap">
    <h1>My Work</h1>
    <p id="csMwError" hidden></p>
    <p style="color:var(--cs-text-muted)">Your authorized queue only. Assignment and ticket status are unchanged by this page.</p>

    <div class="cs-mw-kpis">
        <div class="cs-mw-kpi"><span>My Queue</span><strong id="csMwQueueCount"><?= $csMyWorkJson !== '' ? '…' : count($queue) ?></strong></div>
        <div class="cs-mw-kpi"><span>Unread</span><strong id="csMwUnreadCount"><?= $csMyWorkJson !== '' ? '…' : count($unread) ?></strong></div>
        <div class="cs-mw-kpi"><span>Mentions</span><strong id="csMwMentionCount"><?= $csMyWorkJson !== '' ? '…' : count($mentions) ?></strong></div>
        <div class="cs-mw-kpi"><span>SLA Risk</span><strong id="csMwSlaCount"><?= $csMyWorkJson !== '' ? '…' : count($sla) ?></strong></div>
    </div>

    <div class="cs-mw-card">
        <h2>Needs Attention</h2>
        <div class="cs-mw-actions">
            <a class="cs-mw-btn" href="<?= site_url('customer-support/tickets') ?>">Reply / status from Tickets</a>
            <a class="cs-mw-btn ghost" href="<?= site_url('customer-support/knowledge') ?>">Open KB search</a>
        </div>
        <table class="cs-mw-table" data-cs-module="my-work">
            <thead><tr><th data-cs-col="ticket">Ticket</th><th data-cs-col="subject">Subject</th><th data-cs-col="status">Status</th><th data-cs-col="priority">Priority</th></tr></thead>
            <tbody id="csMwAttention">
            <?php if ($csMyWorkJson !== ''): ?>
                <tr><td colspan="4">Loading My Work…</td></tr>
            <?php else:
            $attention = array_merge($sla, $waiting, $unread);
            $seen = array();
            $shown = 0;
            foreach ($attention as $row) {
                $key = isset($row['ticket_number']) ? (string) $row['ticket_number'] : '';
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                echo $rowHtml($row);
                $shown++;
                if ($shown >= 12) {
                    break;
                }
            }
            if ($shown === 0) {
                echo '<tr><td colspan="4">Nothing needs attention right now.</td></tr>';
            }
            endif;
            ?>
            </tbody>
        </table>
    </div>

    <div class="cs-mw-grid">
        <div>
            <div class="cs-mw-card">
                <h2>My Queue</h2>
                <table class="cs-mw-table">
                    <thead><tr><th>Ticket</th><th>Subject</th><th>Status</th><th>Priority</th></tr></thead>
                    <tbody id="csMwQueue">
                    <?php if ($csMyWorkJson !== ''): ?>
                        <tr><td colspan="4">Loading My Work…</td></tr>
                    <?php elseif (empty($queue)): ?>
                        <tr><td colspan="4">No tickets assigned to you.</td></tr>
                    <?php else: foreach ($queue as $row) { echo $rowHtml($row); } endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="cs-mw-card">
                <h2>My Mentions</h2>
                <table class="cs-mw-table">
                    <thead><tr><th>Ticket</th><th>Mentioned by</th><th>Date</th></tr></thead>
                    <tbody id="csMwMentions">
                    <?php if ($csMyWorkJson !== ''): ?>
                        <tr><td colspan="3">Loading My Work…</td></tr>
                    <?php elseif (empty($mentions)): ?>
                        <tr><td colspan="3">No mentions.</td></tr>
                    <?php else: foreach ($mentions as $row): ?>
                        <tr>
                            <td><a href="<?= esc($ticketUrl(isset($row['ticket_number']) ? $row['ticket_number'] : '')) ?>"><?= esc(isset($row['ticket_number']) ? $row['ticket_number'] : '') ?></a></td>
                            <td><?= esc(isset($row['mentioned_by_name']) ? $row['mentioned_by_name'] : '') ?></td>
                            <td><?= esc($row['created_at']) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div>
            <div class="cs-mw-card">
                <h2>Following</h2>
                <table class="cs-mw-table">
                    <tbody id="csMwFollowing">
                    <?php if ($csMyWorkJson !== ''): ?>
                        <tr><td>Loading My Work…</td></tr>
                    <?php elseif (empty($following)): ?>
                        <tr><td>You are not following any tickets.</td></tr>
                    <?php else: foreach ($following as $row) { echo $rowHtml($row); } endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="cs-mw-card">
                <h2>Recently Viewed</h2>
                <div id="csMwRecent">
                <?php if ($csMyWorkJson !== ''): ?>
                    <p>Loading My Work…</p>
                <?php elseif (empty($recent)): ?>
                    <p>No recent tickets.</p>
                <?php else: foreach ($recent as $row): ?>
                    <div><a href="<?= esc(isset($row['target_url']) ? $row['target_url'] : '#') ?>"><?= esc(isset($row['label']) ? $row['label'] : $row['item_id']) ?></a></div>
                <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="cs-mw-card">
                <h2>Favorite Views</h2>
                <div id="csMwViews">
                <?php if ($csMyWorkJson !== ''): ?>
                    <p>Loading My Work…</p>
                <?php elseif (empty($views)): ?>
                    <p>Pin saved views from Automation → Views.</p>
                <?php else: foreach ($views as $row): ?>
                    <div><?= esc($row['name']) ?></div>
                <?php endforeach; endif; ?>
                </div>
            </div>
            <div class="cs-mw-card">
                <h2>Favorite / Recent Macros</h2>
                <div id="csMwMacros">
                <?php if ($csMyWorkJson !== ''): ?>
                    <p>Loading My Work…</p>
                <?php elseif (empty($macros) && empty($recentMacros)): ?>
                    <p>Apply a macro from ticket detail to start this list.</p>
                <?php endif; ?>
                <?php foreach ($macros as $row): ?><div><?= esc($row['name']) ?></div><?php endforeach; ?>
                <?php foreach ($recentMacros as $row): ?><div><?= esc(isset($row['name']) ? $row['name'] : ('Macro #' . $row['macro_id'])) ?></div><?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php if ($csMyWorkJson !== ''): ?>
<script>
(function () {
    var endpoint = <?= json_encode($csMyWorkJson) ?>;
    var ticketBase = <?= json_encode(site_url('customer-support/tickets')) ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function ticketRow(row) {
        var number = row.ticket_number || '';
        return '<tr><td><a href="' + text(ticketBase) + '/' + encodeURIComponent(number) + '">' + text(number) + '</a></td><td>' + text(row.subject || '') + '</td><td>' + text(row.status || '') + '</td><td>' + text(row.priority || '') + '</td></tr>';
    }
    function list(id, rows, emptyText, renderer) {
        var node = document.getElementById(id);
        if (!node) return;
        node.innerHTML = rows.length ? rows.map(renderer).join('') : emptyText;
    }
    function fail(message) {
        ['csMwQueueCount', 'csMwUnreadCount', 'csMwMentionCount', 'csMwSlaCount'].forEach(function (id) {
            var node = document.getElementById(id);
            if (node) node.textContent = '—';
        });
        ['csMwAttention', 'csMwQueue', 'csMwMentions', 'csMwFollowing'].forEach(function (id) {
            var node = document.getElementById(id);
            if (node) node.innerHTML = '';
        });
        var error = document.getElementById('csMwError');
        if (error) {
            error.hidden = false;
            error.textContent = message;
        }
    }
    fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (response) { return response.json().then(function (payload) { return { ok: response.ok, payload: payload }; }); })
        .then(function (result) {
            if (!result.payload || result.payload.success !== true || !result.payload.data) {
                fail((result.payload && result.payload.message) || 'My Work could not be loaded.');
                return;
            }
            var ws = result.payload.data.workspace || {};
            var queue = ws.queue || [];
            var unread = ws.unread || [];
            var mentions = ws.mentions || [];
            var sla = ws.sla_risk || [];
            var waiting = ws.waiting || [];
            document.getElementById('csMwQueueCount').textContent = String(queue.length);
            document.getElementById('csMwUnreadCount').textContent = String(unread.length);
            document.getElementById('csMwMentionCount').textContent = String(mentions.length);
            document.getElementById('csMwSlaCount').textContent = String(sla.length);
            var seen = {};
            var attention = [];
            sla.concat(waiting, unread).forEach(function (row) {
                var key = row.ticket_number || '';
                if (!key || seen[key] || attention.length >= 12) return;
                seen[key] = true;
                attention.push(row);
            });
            list('csMwAttention', attention, '<tr><td colspan="4">Nothing needs attention right now.</td></tr>', ticketRow);
            list('csMwQueue', queue, '<tr><td colspan="4">No tickets assigned to you.</td></tr>', ticketRow);
            list('csMwMentions', mentions, '<tr><td colspan="3">No mentions.</td></tr>', function (row) {
                var number = row.ticket_number || '';
                return '<tr><td><a href="' + text(ticketBase) + '/' + encodeURIComponent(number) + '">' + text(number) + '</a></td><td>' + text(row.mentioned_by_name || '') + '</td><td>' + text(row.created_at || '') + '</td></tr>';
            });
            list('csMwFollowing', ws.following || [], '<tr><td>You are not following any tickets.</td></tr>', ticketRow);
            var recent = document.getElementById('csMwRecent');
            var recentRows = ws.recent || [];
            recent.innerHTML = recentRows.length ? recentRows.map(function (row) {
                return '<div><a href="' + text(row.target_url || '#') + '">' + text(row.label || row.item_id || '') + '</a></div>';
            }).join('') : '<p>No recent tickets.</p>';
            var views = document.getElementById('csMwViews');
            var viewRows = ws.favorite_views || [];
            views.innerHTML = viewRows.length ? viewRows.map(function (row) { return '<div>' + text(row.name || '') + '</div>'; }).join('') : '<p>Pin saved views from Automation → Views.</p>';
            var macros = (ws.favorite_macros || []).concat(ws.recent_macros || []);
            document.getElementById('csMwMacros').innerHTML = macros.length ? macros.map(function (row) {
                return '<div>' + text(row.name || ('Macro #' + (row.macro_id || ''))) + '</div>';
            }).join('') : '<p>Apply a macro from ticket detail to start this list.</p>';
        })
        .catch(function () { fail('My Work could not be loaded. Navigation remains available.'); });
})();
</script>
<?php endif; ?>
