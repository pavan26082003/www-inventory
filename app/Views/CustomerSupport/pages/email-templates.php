<?php
$studio = isset($emailTemplateStudio) && is_array($emailTemplateStudio) ? $emailTemplateStudio : array();
$templates = isset($studio['templates']) && is_array($studio['templates']) ? $studio['templates'] : array();
$filters = isset($studio['filters']) && is_array($studio['filters']) ? $studio['filters'] : array();
$catalog = isset($studio['catalog']) && is_array($studio['catalog']) ? $studio['catalog'] : array();
$categories = isset($studio['categories']) && is_array($studio['categories']) ? $studio['categories'] : array();
$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$csEtJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$canManage = $csEtJson !== ''
    ? ($authorizationAll || !empty($authorizationPermissions['email.manage']))
    : !empty($studio['can_manage']);
$ready = !empty($studio['ready']);
$success = isset($customer_support_success) ? $customer_support_success : '';
$error = isset($customer_support_error) ? $customer_support_error : '';
$eventLabels = array();
$eventNotes = array();
foreach ($catalog as $event) {
    $eventLabels[$event['key']] = $event['label'];
    $eventNotes[$event['key']] = !empty($event['connected']) ? 'Connected' : 'Not connected';
}
$activeCategory = isset($filters['category']) ? (string) $filters['category'] : 'all';
?>
<style>
.cs-et{color:var(--cs-text)}
.cs-et h1{margin:0;font-size:26px;font-weight:750}
.cs-et-sub{margin:6px 0 0;color:var(--cs-text-muted);font-size:13px}
.cs-et-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:14px}
.cs-et-layout{display:grid;grid-template-columns:220px minmax(0,1fr);gap:14px}
.cs-et-card{background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:8px;box-shadow:var(--cs-shadow-sm)}
.cs-et-side a{display:block;padding:10px 12px;color:var(--cs-text);text-decoration:none;font-size:13px;border-bottom:1px solid var(--cs-border)}
.cs-et-side a.active{color:var(--cs-brand);font-weight:750;background:var(--cs-brand-soft)}
.cs-et-tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:12px}
.cs-et-tools input,.cs-et-tools select{height:40px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);padding:0 10px;font:inherit}
.cs-et-btn{height:40px;border:0;border-radius:8px;background:var(--cs-brand);color:#fff;padding:0 14px;font:750 13px inherit;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.cs-et-btn.quiet{background:var(--cs-surface);color:var(--cs-text);border:1px solid var(--cs-border)}
.cs-et-table{width:100%;border-collapse:collapse;font-size:13px}
.cs-et-table th,.cs-et-table td{padding:10px 8px;border-bottom:1px solid var(--cs-border);text-align:left;vertical-align:middle}
.cs-et-table th{color:var(--cs-text-muted);font-size:11px;text-transform:uppercase}
.cs-et-actions{display:flex;gap:6px;flex-wrap:wrap}
.cs-et-actions button,.cs-et-actions a{height:30px;padding:0 8px;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);font:600 12px inherit;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.cs-et-pill{display:inline-flex;padding:2px 7px;border-radius:99px;background:var(--cs-surface-2);font-size:11px;font-weight:750}
.cs-et-pill.on{background:#dcfce7;color:#15803d}
.cs-et-pill.off{background:#fef3c7;color:#b45309}
.cs-et-note{padding:14px;color:var(--cs-text-muted);font-size:13px}
.cs-et-alert{padding:10px 12px;border-radius:8px;margin-bottom:12px;font-size:13px}
.cs-et-alert.ok{background:#dcfce7;color:#166534}
.cs-et-alert.bad{background:#ffe4e6;color:#9f1239}
@media(max-width:900px){.cs-et-layout{grid-template-columns:1fr}.cs-et-head{flex-direction:column}}
</style>
<div class="cs-et">
    <?php $csEmailNav = 'templates'; include __DIR__ . '/../partials/email-subnav.php'; ?>
    <?php if ($success): ?><div class="cs-et-alert ok"><?= esc($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="cs-et-alert bad"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($csEtJson === '' && !$ready): ?><div class="cs-et-alert bad">Email template storage is not installed. Apply database build 34 before creating templates.</div><?php endif; ?>
    <div class="cs-et-alert bad" id="csEtLoadError" hidden>Email templates could not be loaded. The New Template action remains available.</div>
    <div class="cs-et-head">
        <div>
            <h1>Email Templates</h1>
            <p class="cs-et-sub">Create and manage email templates for customer communications.</p>
        </div>
        <?php if ($canManage && ($ready || $csEtJson !== '')): ?><a class="cs-et-btn" id="csEtNew" href="<?= esc(site_url('customer-support/email/templates/new'), 'attr') ?>">+ New Template</a><?php endif; ?>
    </div>
    <div class="cs-et-layout">
        <aside class="cs-et-card cs-et-side" id="csEtCategories">
            <?php
            $cats = array('all' => 'All Templates') + $categories;
            foreach ($cats as $key => $label):
                $href = site_url('customer-support/email/templates?' . http_build_query(array('category' => $key, 'q' => isset($filters['q']) ? $filters['q'] : '', 'event_key' => isset($filters['event_key']) ? $filters['event_key'] : '', 'status' => isset($filters['status']) ? $filters['status'] : '')));
            ?>
                <a class="<?= $activeCategory === $key ? 'active' : '' ?>" href="<?= esc($href, 'attr') ?>"><?= esc($label) ?></a>
            <?php endforeach; ?>
        </aside>
        <section class="cs-et-card">
            <form class="cs-et-tools" method="get" action="<?= esc(site_url('customer-support/email/templates'), 'attr') ?>">
                <input type="hidden" name="category" value="<?= esc($activeCategory, 'attr') ?>">
                <input type="search" name="q" value="<?= esc(isset($filters['q']) ? $filters['q'] : '', 'attr') ?>" placeholder="Search Templates" aria-label="Search Templates">
                <select name="event_key" aria-label="Event Filter" onchange="this.form.submit()">
                    <option value="">Event Filter</option>
                    <?php foreach ($catalog as $event): ?>
                        <option value="<?= esc($event['key'], 'attr') ?>" <?= isset($filters['event_key']) && $filters['event_key'] === $event['key'] ? 'selected' : '' ?>><?= esc($event['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" aria-label="Status Filter" onchange="this.form.submit()">
                    <option value="">Status Filter</option>
                    <option value="published" <?= isset($filters['status']) && $filters['status'] === 'published' ? 'selected' : '' ?>>Active</option>
                    <option value="draft" <?= isset($filters['status']) && $filters['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </form>
            <div style="overflow:auto">
                <table class="cs-et-table">
                    <thead><tr><th>Name</th><th>Event Type</th><th>Subject</th><th>Status</th><th>Default</th><th>Updated</th><th>Actions</th></tr></thead>
                    <tbody id="csEtRows">
                    <?php if ($csEtJson !== ''): ?>
                        <tr><td colspan="7" class="cs-et-note">Loading email templates…</td></tr>
                    <?php elseif (empty($templates)): ?><tr><td colspan="7" class="cs-et-note">No email templates are configured for this brand.</td></tr><?php else: foreach ($templates as $row): ?>
                        <?php $connected = isset($eventNotes[$row['event_key']]) ? $eventNotes[$row['event_key']] : 'Not connected'; ?>
                        <tr>
                            <td><?= esc($row['name']) ?><div class="cs-et-pill <?= $connected === 'Connected' ? 'on' : 'off' ?>"><?= esc($connected) ?></div></td>
                            <td><?= esc(isset($eventLabels[$row['event_key']]) ? $eventLabels[$row['event_key']] : $row['event_key']) ?></td>
                            <td><?= esc($row['subject']) ?></td>
                            <td><span class="cs-et-pill <?= $row['status'] === 'published' ? 'on' : 'off' ?>"><?= $row['status'] === 'published' ? 'Active' : 'Draft' ?></span></td>
                            <td><?= !empty($row['is_default']) ? 'Yes' : 'No' ?></td>
                            <td><?= esc($row['updated_at'] ? $row['updated_at'] : '') ?></td>
                            <td>
                                <div class="cs-et-actions">
                                    <a href="<?= esc(site_url('customer-support/email/templates/' . (int) $row['id'] . '/edit'), 'attr') ?>">Edit</a>
                                    <a href="<?= esc(site_url('customer-support/email/templates/' . (int) $row['id'] . '/edit'), 'attr') ?>">Preview</a>
                                    <?php if ($canManage): ?>
                                        <form method="post" action="<?= esc(site_url('customer-support/email/templates/' . (int) $row['id'] . '/duplicate'), 'attr') ?>"><?= csrf_field() ?><button type="submit">Duplicate</button></form>
                                        <form method="post" action="<?= esc(site_url('customer-support/email/templates/' . (int) $row['id'] . '/status'), 'attr') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="<?= $row['status'] === 'published' ? 'draft' : 'published' ?>"><button type="submit"><?= $row['status'] === 'published' ? 'Deactivate' : 'Activate' ?></button></form>
                                        <?php if (empty($row['is_default'])): ?><form method="post" action="<?= esc(site_url('customer-support/email/templates/' . (int) $row['id'] . '/default'), 'attr') ?>"><?= csrf_field() ?><button type="submit">Set Default</button></form><?php endif; ?>
                                        <form method="post" action="<?= esc(site_url('customer-support/email/templates/' . (int) $row['id'] . '/delete'), 'attr') ?>" onsubmit="return confirm(<?= !empty($row['is_default']) ? "'Delete the published default? Acknowledgements will use the existing mailbox wording.'" : "'Delete this template?'" ?>);"><?= csrf_field() ?><button type="submit">Delete</button></form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
<?php if ($csEtJson !== ''): ?>
<script>
(function () {
    var endpoint = <?= json_encode($csEtJson) ?>;
    var base = <?= json_encode(site_url('customer-support/email/templates')) ?>;
    var csrf = <?= json_encode(csrf_field()) ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function fail(message) {
        var rows = document.getElementById('csEtRows');
        if (rows) rows.innerHTML = '';
        var error = document.getElementById('csEtLoadError');
        if (error) {
            error.hidden = false;
            error.textContent = message;
        }
    }
    fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (response) { return response.json(); })
        .then(function (payload) {
            if (!payload || payload.success !== true || !payload.data) {
                fail((payload && payload.message) || 'Email templates could not be loaded.');
                return;
            }
            var data = payload.data;
            if (data.ready === false) {
                var create = document.getElementById('csEtNew');
                if (create) create.hidden = true;
                fail('Email template storage is not installed yet. Run the Customer Support migrations before saving templates.');
                return;
            }
            var labels = {};
            var notes = {};
            (data.catalog || []).forEach(function (event) {
                labels[event.key] = event.label;
                notes[event.key] = event.connected ? 'Connected' : 'Not connected';
            });
            var side = document.getElementById('csEtCategories');
            if (side) {
                var category = data.filters && data.filters.category ? data.filters.category : 'all';
                var links = '<a class="' + (category === 'all' ? 'active' : '') + '" href="' + text(base) + '">All Templates</a>';
                var categories = data.categories || {};
                Object.keys(categories).forEach(function (key) {
                    links += '<a class="' + (category === key ? 'active' : '') + '" href="' + text(base) + '?category=' + encodeURIComponent(key) + '">' + text(categories[key]) + '</a>';
                });
                side.innerHTML = links;
            }
            var rows = data.templates || [];
            var body = document.getElementById('csEtRows');
            if (!rows.length) {
                body.innerHTML = '<tr><td colspan="7" class="cs-et-note">No email templates are configured for this brand.</td></tr>';
                return;
            }
            body.innerHTML = rows.map(function (row) {
                var id = parseInt(row.id, 10) || 0;
                var eventKey = row.event_key || row.key || '';
                var connected = notes[eventKey] || 'Not connected';
                var published = row.status === 'published';
                var actions = '<a href="' + text(base) + '/' + id + '/edit">Edit</a><a href="' + text(base) + '/' + id + '/edit">Preview</a>';
                if (data.can_manage) {
                    actions += '<form method="post" action="' + text(base) + '/' + id + '/duplicate">' + csrf + '<button type="submit">Duplicate</button></form>';
                    actions += '<form method="post" action="' + text(base) + '/' + id + '/status">' + csrf + '<input type="hidden" name="status" value="' + (published ? 'draft' : 'published') + '"><button type="submit">' + (published ? 'Deactivate' : 'Activate') + '</button></form>';
                    if (!row.is_default) {
                        actions += '<form method="post" action="' + text(base) + '/' + id + '/default">' + csrf + '<button type="submit">Set Default</button></form>';
                    }
                    actions += '<form method="post" action="' + text(base) + '/' + id + '/delete">' + csrf + '<button type="submit">Delete</button></form>';
                }
                return '<tr><td>' + text(row.name || '') + '<div class="cs-et-pill ' + (connected === 'Connected' ? 'on' : 'off') + '">' + text(connected) + '</div></td><td>' + text(labels[eventKey] || eventKey) + '</td><td>' + text(row.subject || '') + '</td><td><span class="cs-et-pill ' + (published ? 'on' : 'off') + '">' + (published ? 'Active' : 'Draft') + '</span></td><td>' + (row.is_default ? 'Yes' : 'No') + '</td><td>' + text(row.updated_at || '') + '</td><td><div class="cs-et-actions">' + actions + '</div></td></tr>';
            }).join('');
        })
        .catch(function () { fail('Email templates could not be loaded. The New Template action remains available.'); });
})();
</script>
<?php endif; ?>
