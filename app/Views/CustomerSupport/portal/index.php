<?php
$page = isset($page) ? (string) $page : 'dashboard';
$pageTitle = isset($pageTitle) ? (string) $pageTitle : 'Support Home';
$portalContext = isset($portalContext) && is_array($portalContext) ? $portalContext : array();
$portalAccounts = isset($portalAccounts) && is_array($portalAccounts) ? $portalAccounts : array();
$portalProfileMeta = isset($portalProfileMeta) && is_array($portalProfileMeta) ? $portalProfileMeta : array();
$base = site_url('customer-support/portal');
$companyName = isset($portalContext['company']['name']) ? (string) $portalContext['company']['name'] : 'Customer';
$customerName = isset($portalContext['customer']['name']) ? (string) $portalContext['customer']['name'] : 'Customer User';
$customerEmail = isset($portalContext['customer']['email']) ? (string) $portalContext['customer']['email'] : '';
$effectiveRole = isset($portalProfileMeta['effective_role'])
    ? strtoupper((string) $portalProfileMeta['effective_role'])
    : (isset($portalContext['effective_role']) ? strtoupper((string) $portalContext['effective_role']) : 'CUSTOMER');
$roleLabel = isset($portalProfileMeta['role_label'])
    ? (string) $portalProfileMeta['role_label']
    : 'Customer';
$scopeLabel = isset($portalProfileMeta['scope_label'])
    ? (string) $portalProfileMeta['scope_label']
    : 'Own tickets';
$branchSummary = isset($portalProfileMeta['branch_summary'])
    ? (string) $portalProfileMeta['branch_summary']
    : 'Own tickets only';
$canManageCompanyUsers = in_array($effectiveRole, array('COMPANY_ADMIN', 'COMPANY_OWNER'), true);
$hasMultipleAccounts = count($portalAccounts) > 1;
$signOutUrl = isset($portalSignOutUrl) && $portalSignOutUrl !== ''
    ? (string) $portalSignOutUrl
    : get_uri('signin/sign_out');
$avatarLetter = $customerName !== '' ? strtoupper(substr($customerName, 0, 1)) : 'U';
$allowedPages = array(
    'dashboard',
    'tickets',
    'create-ticket',
    'ticket-detail',
    'company-users',
    'help-center',
    'help-search',
    'help-category',
    'help-section',
    'help-article',
    'csat-survey'
);
if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}
$isActive = function ($name) use ($page) {
    return $page === $name ? 'active' : '';
};
$helpActive = in_array($page, array('help-center', 'help-search', 'help-category', 'help-section', 'help-article'), true) ? 'active' : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle) ?> · E-Factor Support</title>
    <style>
        :root{--bg:#f5f7fb;--card:#fff;--ink:#172033;--muted:#6d778a;--line:#e5e9f1;--brand:#3157d5;--brand2:#5d78e8;--soft:#eef2ff;--ok:#157347;--warn:#9a6700;--danger:#b42318;--shadow:0 18px 50px rgba(30,41,59,.08)}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px/1.45 Inter,Segoe UI,Arial,sans-serif}.portal-shell{min-height:100vh}.topbar{height:72px;background:#fff;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px;position:sticky;top:0;z-index:40}.brand{display:flex;align-items:center;gap:12px}.brand-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,var(--brand),var(--brand2));color:#fff;display:grid;place-items:center;font-weight:800;box-shadow:0 8px 22px rgba(49,87,213,.28)}.brand-copy strong{display:block;font-size:15px}.brand-copy span{color:var(--muted);font-size:12px}
        .profile-menu{position:relative}.profile-trigger{display:flex;align-items:center;gap:10px;padding:6px 8px 6px 6px;border:1px solid transparent;border-radius:12px;background:transparent;cursor:pointer;color:inherit;font:inherit;text-align:left;max-width:280px}.profile-trigger:hover,.profile-trigger[aria-expanded="true"]{background:#f7f9fc;border-color:var(--line)}.profile-trigger:focus{outline:2px solid rgba(49,87,213,.35);outline-offset:2px}.avatar{width:34px;height:34px;border-radius:50%;background:#e9edf5;display:grid;place-items:center;font-weight:800;color:#4b5567;flex:0 0 auto}.profile-copy{min-width:0;flex:1 1 auto}.profile-copy strong{display:block;font-size:13px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.profile-copy span{display:block;color:var(--muted);font-size:12px;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.profile-caret{color:#9aa3b4;font-size:11px;flex:0 0 auto;transition:transform .15s ease}.profile-trigger[aria-expanded="true"] .profile-caret{transform:rotate(180deg)}
        .profile-dropdown{position:absolute;top:calc(100% + 8px);right:0;width:min(320px,calc(100vw - 24px));background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:0 18px 50px rgba(30,41,59,.14);padding:0;display:none;overflow:hidden;z-index:50}.profile-dropdown.open{display:block}.profile-identity{padding:16px 16px 14px;border-bottom:1px solid var(--line)}.profile-identity strong{display:block;font-size:15px;margin-bottom:2px}.profile-identity .email{color:var(--muted);font-size:12px;margin-bottom:2px;word-break:break-word}.profile-identity .company{color:#465066;font-size:12px;font-weight:600}.profile-meta{padding:12px 16px;border-bottom:1px solid var(--line);display:grid;gap:10px}.profile-meta-row{display:grid;grid-template-columns:96px minmax(0,1fr);gap:10px;align-items:start}.profile-meta-row dt{margin:0;color:#9aa3b4;font-size:11px;text-transform:uppercase;letter-spacing:.08em;padding-top:1px}.profile-meta-row dd{margin:0;color:var(--ink);font-size:13px;font-weight:600}.profile-actions{padding:8px;display:grid;gap:2px}.profile-action{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:#344054;text-decoration:none;font-weight:600;font-size:13px;border:0;background:transparent;width:100%;text-align:left;cursor:pointer;font-family:inherit}.profile-action:hover,.profile-action:focus{background:var(--soft);color:#2847b7;outline:none}.profile-action.danger{color:var(--danger)}.profile-action.danger:hover,.profile-action.danger:focus{background:#fff1f1;color:var(--danger)}
        .layout{display:grid;grid-template-columns:230px minmax(0,1fr);min-height:calc(100vh - 72px)}.sidebar{background:#fff;border-right:1px solid var(--line);padding:22px 14px}.nav-title{font-size:11px;text-transform:uppercase;letter-spacing:.12em;color:#9aa3b4;padding:8px 12px}.nav-link{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:10px;color:#465066;text-decoration:none;margin-bottom:4px;font-weight:600}.nav-link:hover,.nav-link.active{background:var(--soft);color:#2847b7}.nav-icon{width:20px;height:20px;display:grid;place-items:center}.content{padding:28px;max-width:1440px;width:100%;margin:0 auto}.page-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:22px}.page-head h1{margin:0 0 5px;font-size:26px;letter-spacing:-.02em}.page-head p{margin:0;color:var(--muted)}.toolbar{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 16px}.toolbar .field,.toolbar select,.toolbar input{min-height:36px}.btn{border:0;border-radius:10px;padding:10px 15px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:8px;cursor:pointer}.btn-primary{background:var(--brand);color:#fff;box-shadow:0 8px 20px rgba(49,87,213,.2)}.btn-light{background:#fff;border:1px solid var(--line);color:#344054}.btn-danger{background:#fff1f1;color:var(--danger);border:1px solid #ffd5d2}.card{background:var(--card);border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow)}.flash{padding:12px 14px;border-radius:11px;margin-bottom:16px;border:1px solid}.flash.ok{background:#edfdf4;border-color:#bbf7d0;color:#166534}.flash.err{background:#fff2f1;border-color:#fecaca;color:#991b1b}.flash.warn{background:#fff9e8;border-color:#fde68a;color:#92400e}.scope-note{margin-top:22px;padding:14px;border-radius:12px;background:#f8fafc;color:var(--muted);font-size:12px}.scope-note strong{color:var(--ink)}.account-switch{margin-top:14px}.account-switch select{width:100%;padding:9px 10px;border:1px solid var(--line);border-radius:9px;background:#fff;color:var(--ink)}
        @media(max-width:900px){.layout{grid-template-columns:1fr}.sidebar{display:none}.content{padding:18px}.topbar{padding:0 16px}.page-head{flex-direction:column}.profile-copy{display:none}.profile-dropdown{right:-8px;left:auto;width:min(320px,calc(100vw - 16px))}}
    </style>
</head>
<body>
<div class="portal-shell">
    <header class="topbar">
        <div class="brand">
            <div class="brand-mark">EF</div>
            <div class="brand-copy"><strong>E-Factor Support</strong><span><?= esc($companyName) ?></span></div>
        </div>
        <div class="profile-menu" id="portal-profile-menu">
            <button
                type="button"
                class="profile-trigger"
                id="portal-profile-trigger"
                aria-haspopup="true"
                aria-expanded="false"
                aria-controls="portal-profile-dropdown"
            >
                <span class="avatar" aria-hidden="true"><?= esc($avatarLetter) ?></span>
                <span class="profile-copy">
                    <strong><?= esc($customerName) ?></strong>
                    <span><?= esc($companyName) ?></span>
                </span>
                <span class="profile-caret" aria-hidden="true">▾</span>
            </button>
            <div class="profile-dropdown" id="portal-profile-dropdown" role="menu" aria-labelledby="portal-profile-trigger" hidden>
                <div class="profile-identity">
                    <strong><?= esc($customerName) ?></strong>
                    <?php if ($customerEmail !== ''): ?>
                        <div class="email"><?= esc($customerEmail) ?></div>
                    <?php endif; ?>
                    <div class="company"><?= esc($companyName) ?></div>
                </div>
                <dl class="profile-meta">
                    <div class="profile-meta-row">
                        <dt>Role</dt>
                        <dd><?= esc($roleLabel) ?></dd>
                    </div>
                    <div class="profile-meta-row">
                        <dt>Ticket access</dt>
                        <dd><?= esc($scopeLabel) ?></dd>
                    </div>
                    <div class="profile-meta-row">
                        <dt>Branch access</dt>
                        <dd><?= esc($branchSummary) ?></dd>
                    </div>
                </dl>
                <div class="profile-actions">
                    <?php if ($canManageCompanyUsers): ?>
                        <a class="profile-action" role="menuitem" href="<?= esc($base . '/company-users') ?>">Company Users</a>
                    <?php endif; ?>
                    <?php if ($hasMultipleAccounts): ?>
                        <a class="profile-action" role="menuitem" href="<?= esc(site_url('customer-support/portal/select-account')) ?>">Switch Account</a>
                    <?php endif; ?>
                    <a class="profile-action danger" role="menuitem" href="<?= esc($signOutUrl) ?>">Sign Out</a>
                </div>
            </div>
        </div>
    </header>
    <div class="layout">
        <aside class="sidebar">
            <div class="nav-title">Support</div>
            <a class="nav-link <?= $isActive('dashboard') ?>" href="<?= esc($base) ?>"><span class="nav-icon">⌂</span>Overview</a>
            <a class="nav-link <?= $isActive('tickets') || $isActive('ticket-detail') ? 'active' : '' ?>" href="<?= esc($base . '/tickets') ?>"><span class="nav-icon">▤</span>Tickets</a>
            <a class="nav-link <?= $isActive('create-ticket') ?>" href="<?= esc($base . '/tickets/create') ?>"><span class="nav-icon">＋</span>Create Ticket</a>
            <?php if ($canManageCompanyUsers): ?>
            <a class="nav-link <?= $isActive('company-users') ?>" href="<?= esc($base . '/company-users') ?>"><span class="nav-icon">👥</span>Company Users</a>
            <?php endif; ?>
            <?php if (!empty($portalHelpCenterEnabled)): ?>
            <a class="nav-link <?= $helpActive ?>" href="<?= esc($base . '/help') ?>"><span class="nav-icon">?</span>Help Center</a>
            <?php endif; ?>
            <?php if ($hasMultipleAccounts): ?>
                <div class="nav-title" style="margin-top:18px">Customer account</div>
                <form class="account-switch" method="post" action="<?= esc(site_url('customer-support/portal/select-account')) ?>">
                    <?= csrf_field() ?>
                    <select name="identity_id" onchange="this.form.submit()">
                        <?php foreach ($portalAccounts as $account): ?>
                            <option value="<?= (int) $account['identity_id'] ?>" <?= !empty($account['selected']) ? 'selected' : '' ?>><?= esc($account['company_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
            <div class="scope-note"><strong>Privacy</strong><br>Only public ticket replies and customer-visible attachments are shown here. Internal notes and staff discussions remain private.</div>
        </aside>
        <main class="content">
            <?php if (!empty($portalSuccess)): ?><div class="flash ok"><?= esc($portalSuccess) ?></div><?php endif; ?>
            <?php if (!empty($portalError)): ?><div class="flash err"><?= esc($portalError) ?></div><?php endif; ?>
            <?php if (!empty($portalWarning)): ?><div class="flash warn"><?= esc($portalWarning) ?></div><?php endif; ?>
            <?= view('CustomerSupport/portal/pages/' . $page, get_defined_vars()) ?>
            <?php if (!empty($portalJsonEndpoint)): ?>
            <script>
            (function () {
                var endpoint = <?= json_encode((string) $portalJsonEndpoint) ?>;
                var csrf = <?= json_encode(function_exists('csrf_field') ? csrf_field() : '') ?>;
                var page = <?= json_encode((string) $page) ?>;
                function text(value) {
                    var node = document.createElement('span');
                    node.textContent = value == null ? '' : String(value);
                    return node.innerHTML;
                }
                function fail(message) {
                    document.querySelectorAll('[data-cs-stat]').forEach(function (node) { node.textContent = '\u2014'; });
                    ['csPortalRecent', 'csPortalTicketRows', 'csPortalDetail', 'csPortalCompanyUsers', 'csPortalHelpHome', 'csPortalHelpSearch', 'csPortalHelpCategory', 'csPortalHelpSection', 'csPortalHelpArticle'].forEach(function (id) {
                        var node = document.getElementById(id);
                        if (node) node.textContent = message;
                    });
                    var submit = document.getElementById('csPortalCreateSubmit');
                    if (submit) submit.disabled = true;
                }
                fetch(endpoint, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'}).then(function (response) {
                    return response.json().then(function (body) {
                        if (!response.ok || !body.success) throw new Error(body.message || 'Unable to load this page.');
                        return body.data || {};
                    });
                }).then(function (data) {
                    if (page === 'dashboard') bindDashboard(data);
                    if (page === 'tickets') bindTickets(data);
                    if (page === 'ticket-detail') bindTicket(data);
                    if (page === 'create-ticket') bindCreate(data);
                    if (page === 'company-users') bindCompany(data);
                    if (page === 'help-center') bindHelpHome(data);
                    if (page === 'help-search') bindHelpSearch(data);
                    if (page === 'help-category') bindHelpCategory(data);
                    if (page === 'help-section') bindHelpSection(data);
                    if (page === 'help-article') bindHelpArticle(data);
                }).catch(function (error) { fail(error.message || 'Unable to load this page.'); });
                function bindDashboard(data) {
                    var stats = (data.portalDashboard || {}).stats || {};
                    document.querySelectorAll('[data-cs-stat]').forEach(function (node) {
                        var key = node.getAttribute('data-cs-stat');
                        node.textContent = stats[key] == null ? '0' : String(stats[key]);
                    });
                    var welcome = document.querySelector('.page-head p');
                    if (welcome && data.portalWelcome) welcome.insertAdjacentHTML('afterend', '<p>' + text(data.portalWelcome) + '</p>');
                    var host = document.getElementById('csPortalRecent');
                    var rows = (data.portalDashboard || {}).recent_tickets || [];
                    if (!host) return;
                    host.innerHTML = rows.length ? rows.map(function (row) {
                        return '<div class="row"><a class="ticket-id" href="<?= site_url('customer-support/portal/tickets') ?>/' + encodeURIComponent(row.id || '') + '">' + text(row.id || '') + '</a><div><div class="subject">' + text(row.subject || '') + '</div><div class="muted">' + text(row.product || '') + ' | Updated ' + text(row.updated_relative || '') + '</div></div><div class="hide-sm">' + text(row.priority || '') + '</div><div><span class="pill">' + text(row.status_label || '') + '</span></div></div>';
                    }).join('') : '<div style="padding:28px 20px;color:#6d778a">No tickets yet. Create your first support request.</div>';
                }
                function bindTickets(data) {
                    var queue = data.portalTickets || {};
                    var rows = queue.tickets || [];
                    var body = document.getElementById('csPortalTicketRows');
                    if (body) {
                        body.innerHTML = rows.length ? rows.map(function (row) {
                            var raised = row.is_own_ticket ? '' : '<div class="meta">Raised by ' + text(row.customer_name || '') + '</div>';
                            return '<tr><td><a class="id" href="<?= site_url('customer-support/portal/tickets') ?>/' + encodeURIComponent(row.id || '') + '">' + text(row.id || '') + '</a></td><td><div class="sub">' + text(row.subject || '') + '</div>' + raised + '<div class="meta">Branch / Site: ' + text(row.customer_branch_label || 'Not specified') + '</div></td><td>' + text(row.product || '') + '</td><td>' + text(row.priority || '') + '</td><td><span class="pill">' + text(row.status_label || '') + '</span></td><td><div>' + text(row.updated_relative || '') + '</div><div class="meta">' + text(row.updated || '') + '</div></td></tr>';
                        }).join('') : '<tr><td colspan="6" style="padding:28px;color:#6d778a">No tickets match these filters.</td></tr>';
                    }
                    var count = document.getElementById('csPortalTicketCount');
                    if (count) count.textContent = 'Showing ' + rows.length + ' of ' + (queue.total || 0) + ' ticket(s)';
                    var product = document.querySelector('select[name="product_id"]');
                    if (product) {
                        var selected = (data.portalFilters || {}).product_id || '0';
                        ((data.portalCreateOptions || {}).products || []).forEach(function (row) {
                            var option = document.createElement('option');
                            option.value = row.id;
                            option.textContent = row.product_name || '';
                            if (String(selected) === String(row.id)) option.selected = true;
                            product.appendChild(option);
                        });
                    }
                }
                function bindTicket(data) {
                    var host = document.getElementById('csPortalDetail');
                    var ticket = data.portalTicket || null;
                    if (!host) return;
                    if (!ticket) { host.textContent = 'Ticket not found.'; return; }
                    var id = ticket.id || '';
                    var messages = (ticket.conversation || []).map(function (message) {
                        var type = message.type === 'customer' ? 'customer' : 'agent';
                        var files = (message.attachments || []).map(function (file) {
                            return '<a class="att" target="_blank" href="<?= site_url('customer-support/portal/tickets') ?>/' + encodeURIComponent(id) + '/attachments/' + (parseInt(file.id, 10) || 0) + '/view">' + text(file.original_file_name || 'Attachment') + '</a>';
                        }).join('');
                        return '<div class="msg ' + type + '"><div class="msg-head"><b>' + text(message.name || (type === 'customer' ? 'Customer' : 'E-Factor Support')) + '</b><span>' + text(message.time || '') + '</span></div>' + (String(message.message || '').trim() !== '' ? '<div>' + text(message.message || '').replace(/\n/g, '<br>') + '</div>' : '') + (files ? '<div class="attachments">' + files + '</div>' : '') + '</div>';
                    }).join('');
                    var closeForm = ticket.can_portal_close ? '<form method="post" action="<?= site_url('customer-support/portal/tickets') ?>/' + encodeURIComponent(id) + '/close" onsubmit="return window.confirm(\'Close this ticket? You will not be able to reply unless it is reopened.\');">' + csrf + '<input type="hidden" name="portal_form" value="1"><button class="btn btn-light" type="submit">Close Ticket</button></form>' : '';
                    var reopenForm = ticket.can_portal_reopen ? '<form method="post" style="margin-top:12px" action="<?= site_url('customer-support/portal/tickets') ?>/' + encodeURIComponent(id) + '/reopen">' + csrf + '<input type="hidden" name="portal_form" value="1"><label style="font-weight:800;display:block;margin-bottom:8px">Reopen Ticket</label><textarea class="field" name="reason" rows="3" required placeholder="Why should this request be reopened?"></textarea><div style="display:flex;justify-content:flex-end;margin-top:10px"><button class="btn btn-primary" type="submit">Reopen</button></div></form>' : '';
                    var reply = '';
                    if (ticket.can_reply) {
                        reply = '<form class="reply" method="post" enctype="multipart/form-data" action="<?= site_url('customer-support/portal/tickets') ?>/' + encodeURIComponent(id) + '/reply">' + csrf + '<input type="hidden" name="portal_form" value="1"><label style="font-weight:800;display:block;margin-bottom:8px">Reply to E-Factor Support</label><textarea class="field" name="message" rows="5" placeholder="Add an update or answer the support team..."></textarea><input class="field" style="margin-top:10px" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.csv"><div style="display:flex;justify-content:flex-end;margin-top:10px"><button class="btn btn-primary" type="submit">Send reply</button></div></form>';
                    } else if (!ticket.is_own_ticket) {
                        var scope = String((data.portalContext || {}).effective_access_scope || (data.portalContext || {}).access_scope || '').toUpperCase();
                        reply = '<div class="read-only" style="margin-top:18px">' + (scope === 'BRANCH' ? 'This ticket was raised by another user in your branch and is available to you as read-only.' : 'You can view this company ticket, but only the contact who raised it can reply from the portal.') + '</div>';
                    }
                    var csat = '';
                    var state = data.csatState || {};
                    if (state.can_rate) {
                        csat = '<div class="card panel" style="padding:20px;margin-bottom:18px"><h3 style="margin-top:0">How was your support experience?</h3><form method="post" action="<?= site_url('customer-support/portal/tickets') ?>/' + encodeURIComponent(id) + '/csat">' + csrf + '<div style="display:flex;gap:8px;margin:12px 0 14px">' + [1,2,3,4,5].map(function (n) { return '<label style="cursor:pointer;font-size:28px;color:#d97706"><input type="radio" name="rating" value="' + n + '" required> \u2605</label>'; }).join('') + '</div>' + (state.comment_enabled ? '<label style="font-weight:800;display:block;margin-bottom:8px">Tell us more (optional)</label><textarea class="field" name="comment" rows="3" maxlength="4000" placeholder="What went well, or what could we improve?"></textarea>' : '') + '<div style="display:flex;justify-content:flex-end;margin-top:10px"><button class="btn btn-primary" type="submit">Submit Feedback</button></div></form></div>';
                    } else if (state.submitted) {
                        var response = state.response || {};
                        var rating = parseInt(response.rating, 10) || 0;
                        csat = '<div class="card panel" style="padding:20px;margin-bottom:18px"><h3 style="margin-top:0">Your rating</h3><p style="color:#d97706;font-size:22px;letter-spacing:2px">' + '\u2605'.repeat(rating) + '\u2606'.repeat(Math.max(0, 5 - rating)) + '</p><p>' + text(state.thank_you_message || 'Thank you for your feedback.') + '</p>' + (response.comment ? '<p>' + text(response.comment).replace(/\n/g, '<br>') + '</p>' : '') + (response.submitted_at ? '<p style="color:#6d778a;font-size:12px">Submitted ' + text(response.submitted_at) + '</p>' : '') + '</div>';
                    }
                    var steps = (ticket.timeline || []).map(function (step) { return '<div class="step"><b>' + text(step.status || '') + '</b><span>' + text(step.time || '') + '</span></div>'; }).join('');
                    var chips = (ticket.tags || []).map(function (tag) { return '<span class="pill">' + text(tag.name || tag) + '</span>'; }).join(' ');
                    var products = (ticket.products || []).map(function (product) { return '<span class="pill">' + text(product.name || product.product_name || product) + '</span>'; }).join(' ');
                    host.innerHTML = '<div class="page-head"><div><div style="color:#3157d5;font-weight:800;margin-bottom:5px">' + text(id) + '</div><h1>' + text(ticket.subject || 'Ticket') + '</h1><p>' + text(ticket.product || '') + ' | Created ' + text(ticket.created || '') + '</p>' + (chips || products ? '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">' + chips + products + '</div>' : '') + '</div><a class="btn btn-light" href="<?= site_url('customer-support/portal/tickets') ?>">Back to tickets</a></div><div class="meta-grid"><div class="card meta-box"><span>Status</span><strong>' + text(ticket.status_label || '') + '</strong></div><div class="card meta-box"><span>Priority</span><strong>' + text(ticket.priority || '') + '</strong></div><div class="card meta-box"><span>Product</span><strong>' + text(ticket.product || '') + '</strong></div><div class="card meta-box"><span>Branch / Site</span><strong>' + text(ticket.customer_branch_label || 'Not specified') + '</strong></div><div class="card meta-box"><span>Last updated</span><strong>' + text(ticket.updated_relative || '') + '</strong></div></div>' + csat + '<div class="detail-grid"><section class="card panel"><h3 style="margin-top:0">Conversation</h3><div class="conversation">' + messages + '</div><div class="reply">' + closeForm + reopenForm + '</div>' + reply + '</section><aside class="card panel"><h3 style="margin-top:0">Ticket progress</h3><div class="timeline">' + steps + '</div><div style="margin-top:8px;padding-top:16px;border-top:1px solid #edf0f4;color:#6d778a;font-size:12px">Internal notes, agent discussions and private assignment details are intentionally not shown in the customer portal.</div></aside></div>';
                }
                function bindCreate(data) {
                    var options = data.portalCreateOptions || {};
                    var select = document.getElementById('csPortalProducts');
                    if (select) {
                        (options.products || []).forEach(function (row) {
                            var option = document.createElement('option');
                            option.value = row.id;
                            option.textContent = row.product_name || '';
                            select.appendChild(option);
                        });
                        select.disabled = false;
                    }
                    var priority = document.getElementById('csPortalPriority');
                    if (priority && options.default_priority) {
                        Array.prototype.forEach.call(priority.options, function (option) {
                            option.selected = option.text === options.default_priority;
                        });
                    }
                    var branches = data.portalBranchChoices || [];
                    var host = document.getElementById('csPortalBranches');
                    if (host && branches.length === 1) {
                        host.innerHTML = '<div class="group"><label>Branch / Site</label><div class="branch-fixed">' + text(branches[0].label || '') + '</div><input type="hidden" name="customer_branch_id" value="' + (parseInt(branches[0].id, 10) || 0) + '"></div>';
                    } else if (host && branches.length > 1) {
                        host.innerHTML = '<div class="group"><label>Branch / Site</label><select class="field" name="customer_branch_id" required><option value="">Select branch</option>' + branches.map(function (branch) { return '<option value="' + (parseInt(branch.id, 10) || 0) + '">' + text(branch.label || '') + '</option>'; }).join('') + '</select></div>';
                    }
                    var submit = document.getElementById('csPortalCreateSubmit');
                    if (submit) submit.disabled = false;
                }
                function bindCompany(data) {
                    var host = document.getElementById('csPortalCompanyUsers');
                    if (!host) return;
                    var pageData = data.companyUsersPage || {};
                    var users = pageData.users || [];
                    var actor = String(pageData.actor_role || '').toUpperCase();
                    var scopes = {OWN: 'Own tickets', BRANCH: 'Branch access', COMPANY: 'Company-wide access'};
                    if (!users.length) { host.innerHTML = '<p class="cu-muted">No portal users are linked to this company yet.</p>'; return; }
                    host.innerHTML = '<table class="cu-table"><thead><tr><th>Name</th><th>Email / login</th><th>Effective role</th><th>Ticket access scope</th><th>Branch access</th><th>Status</th><th>Actions</th></tr></thead><tbody>' + users.map(function (user) {
                        var effective = String(user.effective_role || 'CUSTOMER').toUpperCase();
                        var scope = String(user.access_scope || 'OWN').toUpperCase();
                        var owner = effective === 'COMPANY_OWNER';
                        var canManage = !owner && ((actor === 'COMPANY_OWNER' && (effective === 'CUSTOMER' || effective === 'COMPANY_ADMIN')) || (actor === 'COMPANY_ADMIN' && effective === 'CUSTOMER'));
                        var action = '<?= site_url('customer-support/portal/company-users') ?>/' + (parseInt(user.id, 10) || 0);
                        var mapped = {};
                        String(user.branch_access || '').split(',').forEach(function (value) {
                            var branchId = parseInt(value, 10) || 0;
                            if (branchId > 0) mapped[branchId] = true;
                        });
                        var branches = (data.companyUserBranches || []).map(function (branch) {
                            var branchId = parseInt(branch.id, 10) || 0;
                            return '<label style="display:inline-flex;align-items:center;gap:4px;font-size:12px"><input type="checkbox" name="branches[]" value="' + branchId + '"' + (mapped[branchId] ? ' checked' : '') + '> ' + text(branch.label || '') + '</label>';
                        }).join('');
                        var actions = '<span class="cu-muted">No actions available</span>';
                        if (owner) {
                            actions = '<div class="cu-owner">Company Owner is managed in E-Factor. Role and status cannot be changed here.</div>';
                        } else if (canManage) {
                            var status = String(user.status || '');
                            actions = '<div class="cu-actions"><form method="post" action="' + action + '">' + csrf + '<input type="hidden" name="action" value="set_scope"><select name="access_scope">' + Object.keys(scopes).map(function (key) { return '<option value="' + key + '"' + (scope === key ? ' selected' : '') + '>' + scopes[key] + '</option>'; }).join('') + '</select><button class="btn btn-light" type="submit">Save scope</button></form><form method="post" action="' + action + '">' + csrf + '<input type="hidden" name="action" value="set_branches">' + branches + '<button class="btn btn-light" type="submit">Save branches</button></form>' + (status.toLowerCase() === 'active' ? '<form method="post" action="' + action + '" onsubmit="return window.confirm(\'Deactivate this portal user?\');">' + csrf + '<input type="hidden" name="action" value="deactivate"><button class="btn btn-danger" type="submit">Deactivate</button></form>' : '<form method="post" action="' + action + '">' + csrf + '<input type="hidden" name="action" value="activate"><button class="btn btn-light" type="submit">Activate</button></form>') + (actor === 'COMPANY_OWNER' && String(user.assigned_role || '').toUpperCase() === 'CUSTOMER' ? '<form method="post" action="' + action + '">' + csrf + '<input type="hidden" name="action" value="promote_admin"><button class="btn btn-primary" type="submit">Promote to Company Admin</button></form>' : '') + (actor === 'COMPANY_OWNER' && effective === 'COMPANY_ADMIN' ? '<form method="post" action="' + action + '">' + csrf + '<input type="hidden" name="action" value="demote_admin"><button class="btn btn-light" type="submit">Demote to Customer</button></form>' : '') + '</div>';
                        }
                        return '<tr><td><strong>' + text(user.name || '') + '</strong></td><td>' + text(user.email || '\u2014') + '</td><td>' + text(user.role_label || 'Customer') + '</td><td>' + text(user.scope_label || 'Own tickets') + '</td><td>' + text(user.branch_access || '\u2014') + '</td><td><span class="cu-status">' + text(user.status || '') + '</span></td><td>' + actions + '</td></tr>';
                    }).join('') + '</tbody></table>';
                }
                function articleLink(row) {
                    return '<a class="help-item" href="<?= site_url('customer-support/portal/help/article') ?>/' + encodeURIComponent(row.slug || '') + '"><strong>' + text(row.title || '') + '</strong></a>';
                }
                function bindHelpHome(data) {
                    var host = document.getElementById('csPortalHelpHome');
                    if (!host) return;
                    if (data.helpUnavailable || data.helpReady === false) { host.textContent = 'The Help Center is not available.'; return; }
                    var categories = (data.helpCategories || []).map(function (row) {
                        return '<a class="help-tile" href="<?= site_url('customer-support/portal/help/category') ?>/' + encodeURIComponent(row.slug || '') + '"><strong>' + text(row.name || '') + '</strong><span>' + (parseInt(row.article_count, 10) || 0) + ' articles</span></a>';
                    }).join('');
                    host.innerHTML = '<h2 style="margin:0 0 10px;font-size:16px">Categories</h2><div class="help-grid">' + (categories || '<div class="help-empty">No published Help Center categories yet.</div>') + '</div><div class="help-cols"><div><h2>Popular</h2><div class="help-list">' + ((data.helpPopular || []).map(articleLink).join('') || '<div class="help-empty">No article views yet.</div>') + '</div></div><div><h2>Recently updated</h2><div class="help-list">' + ((data.helpRecent || []).map(articleLink).join('') || '<div class="help-empty">No published articles yet.</div>') + '</div></div></div>';
                }
                function bindHelpSearch(data) {
                    var host = document.getElementById('csPortalHelpSearch');
                    if (!host) return;
                    var search = data.helpSearch || {};
                    var rows = search.rows || [];
                    var query = data.helpQuery || '';
                    if (query === '') { host.innerHTML = '<div class="help-empty">Enter a search term to find published articles.</div>'; return; }
                    host.innerHTML = rows.length ? rows.map(function (row) { return articleLink(row) + (row.excerpt ? '' : ''); }).join('') : '<div class="help-empty">No published articles matched this search.</div>';
                }
                function bindHelpCategory(data) {
                    var host = document.getElementById('csPortalHelpCategory');
                    if (!host) return;
                    if (!data || !data.helpCategory) { host.textContent = 'That Help Center category is not available.'; return; }
                    host.innerHTML = '<div class="page-head"><h1>' + text(data.helpCategory.name || '') + '</h1><p>' + text(data.helpCategory.description || '') + '</p></div>' + (data.helpSections || []).map(function (row) { return '<a class="help-tile" href="<?= site_url('customer-support/portal/help/section') ?>/' + encodeURIComponent(row.slug || '') + '">' + text(row.name || '') + '</a>'; }).join('') + (data.helpArticles || []).map(articleLink).join('');
                }
                function bindHelpSection(data) {
                    var host = document.getElementById('csPortalHelpSection');
                    if (!host) return;
                    if (!data || !data.helpSection) { host.textContent = 'That Help Center section is not available.'; return; }
                    host.innerHTML = '<div class="page-head"><h1>' + text(data.helpSection.name || '') + '</h1></div>' + ((data.helpArticles || []).map(articleLink).join('') || '<div class="help-empty">No published articles in this section.</div>');
                }
                function bindHelpArticle(data) {
                    var host = document.getElementById('csPortalHelpArticle');
                    if (!host) return;
                    var article = data.helpArticle || null;
                    if (!article || data.helpUnavailable) { host.innerHTML = '<div class="help-empty-state"><h1>Article unavailable</h1><p>This article is not available in the Help Center.</p></div>'; return; }
                    var base = '<?= site_url('customer-support/portal/help') ?>';
                    var crumb = '<nav class="help-crumb" aria-label="Help Center breadcrumb"><a href="' + base + '">Help Center</a>';
                    if (article.category_name && article.category_slug) crumb += ' <span class="sep">/</span> <a href="' + base + '/category/' + encodeURIComponent(article.category_slug) + '">' + text(article.category_name) + '</a>';
                    if (article.section_name && article.section_slug) crumb += ' <span class="sep">/</span> <a href="' + base + '/section/' + encodeURIComponent(article.section_slug) + '">' + text(article.section_name) + '</a>';
                    crumb += '</nav>';
                    var chips = '';
                    if (article.category_name) chips += '<span class="help-chip">' + text(article.category_name) + '</span>';
                    if (article.section_name) chips += '<span class="help-chip">' + text(article.section_name) + '</span>';
                    (data.helpProducts || []).forEach(function (product) { if (product.name) chips += '<span class="help-chip help-chip-muted">' + text(product.name) + '</span>'; });
                    (data.helpTags || []).forEach(function (tag) { chips += '<span class="help-chip help-chip-muted">' + text(tag.name || tag.tag || tag) + '</span>'; });
                    var vote = data.helpVote || null;
                    var voted = vote && vote.is_helpful != null;
                    var related = (data.helpRelated || []).map(function (row) { return '<a href="' + base + '/article/' + encodeURIComponent(row.slug || '') + '">' + text(row.title || '') + '</a>'; }).join('');
                    host.innerHTML = crumb + '<header class="help-article-head"><h1>' + text(article.title || '') + '</h1>' + (article.summary ? '<p class="help-article-summary">' + text(article.summary) + '</p>' : '') + '<div class="help-article-meta">' + chips + '</div></header><article class="help-article-surface"><div class="help-prose">' + (article.content_html || '') + '</div></article><section class="help-feedback-card" aria-label="Article feedback"><h2>Was this article helpful?</h2>' + (voted ? '<p class="help-vote-note">' + (parseInt(vote.is_helpful, 10) === 1 ? 'Thanks for your feedback. You voted Yes.' : 'Thanks for your feedback. You voted No.') + '</p>' : '<p>Your feedback helps us improve these guides.</p>') + '<form class="help-vote-actions" method="post" action="' + base + '/article/' + encodeURIComponent(article.slug || '') + '/feedback">' + csrf + '<button class="btn ' + (voted && parseInt(vote.is_helpful, 10) === 1 ? 'btn-primary' : 'btn-light') + '" type="submit" name="vote" value="yes">Yes</button><button class="btn ' + (voted && parseInt(vote.is_helpful, 10) === 0 ? 'btn-primary' : 'btn-light') + '" type="submit" name="vote" value="no">No</button></form></section><section class="help-support-card" aria-label="Need more help"><h2>Still need help?</h2><p>If this guide did not solve your issue, our support team can help.</p><a class="btn btn-primary" href="<?= site_url('customer-support/portal/tickets/create') ?>">Create Support Ticket</a></section>' + (related ? '<section class="help-related-card" aria-label="Related articles"><h2>Related articles</h2><div class="help-related-list">' + related + '</div></section>' : '');
                }
            })();
            </script>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
(function () {
    var menu = document.getElementById('portal-profile-menu');
    var trigger = document.getElementById('portal-profile-trigger');
    var panel = document.getElementById('portal-profile-dropdown');
    if (!menu || !trigger || !panel) {
        return;
    }

    function setOpen(open) {
        if (open) {
            panel.classList.add('open');
            panel.removeAttribute('hidden');
            trigger.setAttribute('aria-expanded', 'true');
        } else {
            panel.classList.remove('open');
            panel.setAttribute('hidden', 'hidden');
            trigger.setAttribute('aria-expanded', 'false');
        }
    }

    function isOpen() {
        return trigger.getAttribute('aria-expanded') === 'true';
    }

    trigger.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        setOpen(!isOpen());
    });

    document.addEventListener('click', function (event) {
        if (!menu.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setOpen(false);
            trigger.focus();
        }
    });
})();
</script>
</body>
</html>
