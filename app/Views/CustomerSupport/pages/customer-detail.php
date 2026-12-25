<?php

$customer = isset($customer) && is_array($customer) ? $customer : array();
$companies = isset($companies) && is_array($companies) ? $companies : array();
$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$canUiPermission = function ($permissionKey) use ($authorizationAll, $authorizationPermissions) {
    return $authorizationAll || !empty($authorizationPermissions[$permissionKey]);
};
$canCustomerEdit = $canUiPermission('customer.edit');
$canCustomerDelete = $canUiPermission('customer.delete');
$csCdJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$canViewTickets = $csCdJson !== ''
    ? $canUiPermission('ticket.view')
    : !empty($canViewTickets);

$customerName = isset($customer['name']) && trim((string) $customer['name']) !== ''
    ? trim((string) $customer['name'])
    : 'Customer';
$customerCode = isset($customer['customer_code']) && trim((string) $customer['customer_code']) !== ''
    ? trim((string) $customer['customer_code'])
    : 'No customer code';
$customerEmail = !empty($customer['email']) ? trim((string) $customer['email']) : '';
$customerPhone = !empty($customer['phone']) ? trim((string) $customer['phone']) : '';
$status = isset($customer['status']) && trim((string) $customer['status']) !== ''
    ? trim((string) $customer['status'])
    : 'Active';
$statusClass = strtolower($status) === 'active' ? 'is-active' : 'is-inactive';

$nameParts = preg_split('/\s+/', $customerName);
$initials = '';
if (is_array($nameParts)) {
    foreach ($nameParts as $namePart) {
        if ($namePart === '') {
            continue;
        }
        $initials .= strtoupper(substr($namePart, 0, 1));
        if (strlen($initials) >= 2) {
            break;
        }
    }
}
if ($initials === '') {
    $initials = 'C';
}

$companyName = 'No company assigned';
$companyFactorBrand = '';
if (!empty($customer['customer_company_id'])) {
    foreach ($companies as $company) {
        if (isset($company['id']) && (int) $company['id'] === (int) $customer['customer_company_id']) {
            $companyName = isset($company['name']) && trim((string) $company['name']) !== ''
                ? (string) $company['name']
                : 'No company assigned';
            if (isset($company['factor_brand_id']) && (int) $company['factor_brand_id'] > 0) {
                $companyFactorBrand = (string) (int) $company['factor_brand_id'];
            }
            break;
        }
    }
}

$portalAccess = isset($portalAccess) && is_array($portalAccess) ? $portalAccess : array();
$portalIdentities = isset($portalAccess['identities']) && is_array($portalAccess['identities'])
    ? $portalAccess['identities']
    : array();
$portalBranches = isset($portalAccess['branches']) && is_array($portalAccess['branches'])
    ? $portalAccess['branches']
    : array();
$portalScopeLabels = array(
    'OWN' => 'Own tickets only',
    'BRANCH' => 'Selected branches',
    'COMPANY' => 'Entire company'
);
$portalRoleLabels = array(
    'CUSTOMER' => 'Customer',
    'COMPANY_ADMIN' => 'Company Admin',
    'COMPANY_OWNER' => 'Company Owner'
);
$linkedFactor = '';
if (!empty($portalIdentities[0])) {
    $linkedName = isset($portalIdentities[0]['display_name']) ? trim((string) $portalIdentities[0]['display_name']) : '';
    $linkedId = isset($portalIdentities[0]['factor_user_id']) ? trim((string) $portalIdentities[0]['factor_user_id']) : '';
    $linkedFactor = trim($linkedName . ($linkedId !== '' ? ' · ' . $linkedId : ''));
}

$customerTickets = isset($customerTickets) && is_array($customerTickets) ? $customerTickets : array();
$customerTicketCounts = isset($customerTicketCounts) && is_array($customerTicketCounts) ? $customerTicketCounts : array();
$customerActivities = isset($customerActivities) && is_array($customerActivities) ? $customerActivities : array();
$ticketQuery = isset($ticketQuery) ? (string) $ticketQuery : '';
$ticketStatus = isset($ticketStatus) ? (string) $ticketStatus : '';
$activeTab = isset($activeTab) ? (string) $activeTab : 'overview';
if (!in_array($activeTab, array('overview', 'tickets', 'portal', 'activity'), true)) {
    $activeTab = 'overview';
}
$ticketTotal = isset($customerTicketCounts['All']) ? (int) $customerTicketCounts['All'] : 0;
$ticketOpen = (isset($customerTicketCounts['New']) ? (int) $customerTicketCounts['New'] : 0)
    + (isset($customerTicketCounts['Open']) ? (int) $customerTicketCounts['Open'] : 0)
    + (isset($customerTicketCounts['In Progress']) ? (int) $customerTicketCounts['In Progress'] : 0)
    + (isset($customerTicketCounts['Pending Customer']) ? (int) $customerTicketCounts['Pending Customer'] : 0);
$ticketResolved = (isset($customerTicketCounts['Resolved']) ? (int) $customerTicketCounts['Resolved'] : 0)
    + (isset($customerTicketCounts['Closed']) ? (int) $customerTicketCounts['Closed'] : 0);
$ticketStatuses = array('New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed');

$activityLabel = function ($type) {
    $type = strtolower(trim((string) $type));
    $labels = array(
        'ticket.created' => 'Ticket created',
        'ticket.status_changed' => 'Status changed',
        'ticket.assigned' => 'Assignment changed',
        'ticket.reply_added' => 'Reply added',
        'ticket.customer_reply' => 'Customer reply',
        'ticket.closed' => 'Ticket closed',
        'ticket.reopened' => 'Ticket reopened',
        'ticket.resolved' => 'Ticket resolved'
    );
    if (isset($labels[$type])) {
        return $labels[$type];
    }
    $type = str_replace(array('ticket.', '_', '.'), array('', ' ', ' '), $type);
    return $type !== '' ? ucwords($type) : 'Ticket event';
};

$show = function ($value) {
    $value = trim((string) $value);
    return $value !== '' ? $value : '—';
};
?>

<style>
.cs-cd{display:flex;flex-direction:column;gap:14px;width:100%;min-width:0}
.cs-cd-header,.cs-cd-card{background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:8px}
.cs-cd-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:16px 18px}
.cs-cd-identity{display:flex;gap:14px;min-width:0}
.cs-cd-avatar{width:52px;height:52px;flex:0 0 auto;display:grid;place-items:center;border-radius:8px;background:var(--cs-brand-soft);color:var(--cs-brand);font-size:18px;font-weight:750}
.cs-cd-identity h1{margin:0;color:var(--cs-text);font-size:22px;line-height:1.25;letter-spacing:-.02em}
.cs-cd-meta{display:flex;flex-wrap:wrap;gap:6px 14px;margin-top:6px;color:var(--cs-text-muted);font-size:13px}
.cs-cd-meta b{color:var(--cs-text);font-weight:650}
.cs-cd-badge{display:inline-flex;align-items:center;gap:6px;height:24px;padding:0 8px;border-radius:6px;background:var(--cs-surface-2);color:var(--cs-text-muted);font-size:12px;font-weight:750}
.cs-cd-badge.is-active{background:var(--cs-brand-soft);color:var(--cs-brand-strong)}
.cs-cd-actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end}
.cs-cd-button{height:34px;display:inline-flex;align-items:center;justify-content:center;padding:0 12px;border:1px solid var(--cs-border-strong);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);text-decoration:none;font:650 13px/1 inherit;cursor:pointer}
.cs-cd-button:hover{background:var(--cs-surface-2)}
.cs-cd-button.primary{border-color:var(--cs-brand);background:var(--cs-brand);color:#fff}
.cs-cd-button.primary:hover{background:var(--cs-brand-strong)}
.cs-cd-button.danger:hover{border-color:var(--cs-border-strong);color:var(--cs-text)}
.cs-cd-tabs{display:flex;gap:4px;padding:4px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);overflow-x:auto}
.cs-cd-tab{height:34px;flex:0 0 auto;border:0;border-radius:6px;background:transparent;color:var(--cs-text-muted);padding:0 12px;font:650 13px/1 inherit;cursor:pointer}
.cs-cd-tab[aria-selected="true"]{background:var(--cs-brand-soft);color:var(--cs-brand-strong)}
.cs-cd-panel[hidden]{display:none}
.cs-cd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.cs-cd-card{min-width:0;overflow:hidden}
.cs-cd-card h2{margin:0;padding:14px 16px;border-bottom:1px solid var(--cs-border-soft);color:var(--cs-text);font-size:14px}
.cs-cd-body{padding:14px 16px}
.cs-cd-facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 16px}
.cs-cd-facts label,.cs-cd-field label{display:block;margin-bottom:4px;color:var(--cs-text-subtle);font-size:11px;font-weight:750;letter-spacing:.04em;text-transform:uppercase}
.cs-cd-facts div,.cs-cd-value{color:var(--cs-text);font-size:14px;font-weight:550;word-break:break-word}
.cs-cd-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.cs-cd-stat{padding:12px;border:1px solid var(--cs-border-soft);border-radius:8px;background:var(--cs-surface-2)}
.cs-cd-stat span{display:block;color:var(--cs-text-subtle);font-size:11px;font-weight:750;letter-spacing:.04em;text-transform:uppercase}
.cs-cd-stat strong{display:block;margin-top:4px;color:var(--cs-text);font-size:22px}
.cs-cd-filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
.cs-cd-filters input,.cs-cd-filters select,.cs-cd-select{height:34px;min-width:0;border:1px solid var(--cs-border-strong);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);padding:0 10px;font:inherit}
.cs-cd-filters input{flex:1 1 220px}
.cs-cd-table-wrap{width:100%;overflow-x:auto}
.cs-cd-table{width:100%;border-collapse:collapse;min-width:760px}
.cs-cd-table th,.cs-cd-table td{padding:10px 12px;border-top:1px solid var(--cs-border-soft);text-align:left;vertical-align:top}
.cs-cd-table th{color:var(--cs-text-subtle);font-size:11px;font-weight:750;letter-spacing:.04em;text-transform:uppercase}
.cs-cd-table a{color:var(--cs-brand);font-weight:750;text-decoration:none}
.cs-cd-table a:hover{text-decoration:underline}
.cs-cd-subject{display:block;max-width:280px;overflow:hidden;color:var(--cs-text);font-weight:650;text-overflow:ellipsis;white-space:nowrap}
.cs-cd-empty{padding:28px 16px;color:var(--cs-text-muted);text-align:center}
.cs-cd-empty strong{display:block;margin-bottom:4px;color:var(--cs-text)}
.cs-cd-person{padding:14px 0;border-top:1px solid var(--cs-border-soft)}
.cs-cd-person:first-child{border-top:0;padding-top:0}
.cs-cd-person h3{margin:0 0 4px;color:var(--cs-text);font-size:15px}
.cs-cd-note{margin:6px 0;color:var(--cs-text-muted);font-size:13px}
.cs-cd-choice{display:flex;align-items:flex-start;gap:8px;margin:6px 0;color:var(--cs-text);font-size:14px}
.cs-cd-choice input{margin-top:2px}
.cs-cd-group{margin-top:14px}
.cs-cd-group h4{margin:0 0 8px;color:var(--cs-text);font-size:13px}
.cs-cd-alert{margin:0 0 12px;padding:10px 12px;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface-2);color:var(--cs-text)}
.cs-cd-activity{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 16px;padding:12px 0;border-top:1px solid var(--cs-border-soft)}
.cs-cd-activity:first-child{border-top:0;padding-top:0}
.cs-cd-activity time{color:var(--cs-text-subtle);font-size:12px;white-space:nowrap}
@media(max-width:800px){
.cs-cd-header,.cs-cd-grid,.cs-cd-facts,.cs-cd-stats{display:grid;grid-template-columns:1fr}
.cs-cd-header{gap:12px}
.cs-cd-actions{justify-content:flex-start}
.cs-cd-activity{grid-template-columns:1fr}
}
</style>

<div class="cs-cd">
    <section class="cs-cd-header">
        <div class="cs-cd-identity">
            <div class="cs-cd-avatar" id="csCdAvatar" aria-hidden="true"><?= $csCdJson !== '' ? '…' : esc($initials) ?></div>
            <div>
                <h1 id="csCdName"><?= $csCdJson !== '' ? '…' : esc($customerName) ?></h1>
                <div class="cs-cd-meta">
                    <span class="cs-cd-badge <?= $csCdJson !== '' ? '' : esc($statusClass) ?>" id="csCdStatus"><?= $csCdJson !== '' ? '…' : esc($status) ?></span>
                    <span id="csCdCode"><?= $csCdJson !== '' ? '…' : esc($customerCode) ?></span>
                    <span id="csCdEmail"><?= $csCdJson !== '' ? '…' : esc($customerEmail !== '' ? $customerEmail : 'No email') ?></span>
                    <span id="csCdCompany"><?= $csCdJson !== '' ? '…' : esc($companyName) ?></span>
                    <span id="csCdFactor"><?= $csCdJson !== '' ? '…' : esc($linkedFactor !== '' ? 'E-Factor ' . $linkedFactor : 'No linked E-Factor user') ?></span>
                </div>
            </div>
        </div>
        <div class="cs-cd-actions">
            <a class="cs-cd-button" href="<?= esc(site_url('customer-support/customers')) ?>">Back to Customers</a>
            <?php if ($canCustomerEdit): ?>
                <button type="button" class="cs-cd-button primary" onclick="CSCustomerDetail.edit()">Edit Customer</button>
            <?php endif; ?>
            <?php if ($canCustomerDelete): ?>
                <button type="button" class="cs-cd-button danger" onclick="CSCustomerDetail.remove()">Delete</button>
            <?php endif; ?>
        </div>
    </section>

    <div class="cs-cd-tabs" role="tablist">
        <?php foreach (array('overview' => 'Overview', 'tickets' => 'Tickets', 'portal' => 'Portal Access', 'activity' => 'Activity') as $tabId => $tabLabel): ?>
            <button type="button" class="cs-cd-tab" role="tab" id="cs-cd-tab-<?= esc($tabId) ?>" data-cs-tab="<?= esc($tabId) ?>" aria-controls="cs-cd-panel-<?= esc($tabId) ?>" aria-selected="<?= $activeTab === $tabId ? 'true' : 'false' ?>"><?= esc($tabLabel) ?></button>
        <?php endforeach; ?>
    </div>

    <section class="cs-cd-panel" id="cs-cd-panel-overview" role="tabpanel" aria-labelledby="cs-cd-tab-overview" <?= $activeTab === 'overview' ? '' : 'hidden' ?>>
        <div class="cs-cd-grid">
            <article class="cs-cd-card">
                <h2>Customer</h2>
                <div class="cs-cd-body">
                    <div class="cs-cd-facts">
                        <div><label>Name</label><div id="csCdFactName"><?= $csCdJson !== '' ? '…' : esc($customerName) ?></div></div>
                        <div><label>Customer code</label><div id="csCdFactCode"><?= $csCdJson !== '' ? '…' : esc($show($customerCode === 'No customer code' ? '' : $customerCode)) ?></div></div>
                        <div><label>Email</label><div id="csCdFactEmail"><?= $csCdJson !== '' ? '…' : esc($show($customerEmail)) ?></div></div>
                        <div><label>Phone</label><div id="csCdFactPhone"><?= $csCdJson !== '' ? '…' : esc($show($customerPhone)) ?></div></div>
                        <div><label>Status</label><div id="csCdFactStatus"><?= $csCdJson !== '' ? '…' : esc($status) ?></div></div>
                        <div><label>Support brand</label><div id="csCdFactBrand"><?= $csCdJson !== '' ? '…' : esc($show(isset($customer['brand_id']) ? $customer['brand_id'] : '')) ?></div></div>
                        <div><label>Created</label><div id="csCdFactCreated"><?= $csCdJson !== '' ? '…' : esc($show(isset($customer['created_at']) ? $customer['created_at'] : '')) ?></div></div>
                        <div><label>Updated</label><div id="csCdFactUpdated"><?= $csCdJson !== '' ? '…' : esc($show(isset($customer['updated_at']) ? $customer['updated_at'] : '')) ?></div></div>
                    </div>
                </div>
            </article>
            <article class="cs-cd-card">
                <h2>Company and access</h2>
                <div class="cs-cd-body">
                    <div class="cs-cd-facts">
                        <div><label>Customer company</label><div id="csCdFactCompany"><?= $csCdJson !== '' ? '…' : esc($companyName) ?></div></div>
                        <div><label>E-Factor brand</label><div id="csCdFactFactorBrand"><?= $csCdJson !== '' ? '…' : esc($show($companyFactorBrand)) ?></div></div>
                        <div><label>Linked E-Factor user</label><div id="csCdFactLinked"><?= $csCdJson !== '' ? '…' : esc($show($linkedFactor)) ?></div></div>
                        <div><label>Portal identities</label><div id="csCdFactIdentities"><?= $csCdJson !== '' ? '…' : count($portalIdentities) ?></div></div>
                    </div>
                    <?php if ($canViewTickets): ?>
                        <div class="cs-cd-stats" style="margin-top:16px">
                            <div class="cs-cd-stat"><span>Tickets</span><strong id="csCdTicketTotal"><?= $csCdJson !== '' ? '…' : (int) $ticketTotal ?></strong></div>
                            <div class="cs-cd-stat"><span>Open</span><strong id="csCdTicketOpen"><?= $csCdJson !== '' ? '…' : (int) $ticketOpen ?></strong></div>
                            <div class="cs-cd-stat"><span>Resolved or closed</span><strong id="csCdTicketResolved"><?= $csCdJson !== '' ? '…' : (int) $ticketResolved ?></strong></div>
                        </div>
                    <?php else: ?>
                        <p class="cs-cd-note">Ticket totals are hidden because this account cannot view tickets.</p>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    </section>

    <section class="cs-cd-panel" id="cs-cd-panel-tickets" role="tabpanel" aria-labelledby="cs-cd-tab-tickets" <?= $activeTab === 'tickets' ? '' : 'hidden' ?>>
        <article class="cs-cd-card">
            <h2>Tickets</h2>
            <div class="cs-cd-body">
                <div id="csCdTickets">
                <?php if ($csCdJson !== ''): ?>
                    <div class="cs-cd-empty"><strong>Loading tickets…</strong></div>
                <?php elseif (!$canViewTickets): ?>
                    <div class="cs-cd-empty"><strong>Tickets are unavailable</strong><span>This account does not have ticket view permission.</span></div>
                <?php else: ?>
                    <?php if (!empty($customerTicketError)): ?>
                        <div class="cs-cd-alert"><?= esc($customerTicketError) ?></div>
                    <?php endif; ?>
                    <form class="cs-cd-filters" method="get" action="<?= esc(site_url('customer-support/customers/view/' . (int) $customer['id'])) ?>">
                        <input type="hidden" name="tab" value="tickets">
                        <input type="search" name="ticket_q" value="<?= esc($ticketQuery, 'attr') ?>" placeholder="Search ticket number or subject" maxlength="120">
                        <select name="ticket_status">
                            <option value="">All statuses</option>
                            <?php foreach ($ticketStatuses as $statusOption): ?>
                                <option value="<?= esc($statusOption, 'attr') ?>" <?= $ticketStatus === $statusOption ? 'selected' : '' ?>><?= esc($statusOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="cs-cd-button" type="submit">Filter</button>
                    </form>
                    <?php if (empty($customerTickets)): ?>
                        <div class="cs-cd-empty"><strong>No tickets</strong><span>No authorized tickets match this customer.</span></div>
                    <?php else: ?>
                        <div class="cs-cd-table-wrap">
                            <table class="cs-cd-table">
                                <thead>
                                    <tr>
                                        <th>Ticket</th>
                                        <th>Subject</th>
                                        <th>Product</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Assignment</th>
                                        <th>Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($customerTickets as $ticket): ?>
                                        <?php
                                        $ticketNumber = isset($ticket['ticket_number']) ? (string) $ticket['ticket_number'] : '';
                                        $assignment = trim(
                                            (isset($ticket['team_name']) ? (string) $ticket['team_name'] : '')
                                            . ((isset($ticket['agent_name']) && trim((string) $ticket['agent_name']) !== '')
                                                ? ' · ' . trim((string) $ticket['agent_name'])
                                                : '')
                                        );
                                        ?>
                                        <tr>
                                            <td><?php if ($ticketNumber !== ''): ?><a href="<?= esc(site_url('customer-support/tickets/' . rawurlencode($ticketNumber))) ?>"><?= esc($ticketNumber) ?></a><?php else: ?>—<?php endif; ?></td>
                                            <td><span class="cs-cd-subject"><?= esc(isset($ticket['subject']) ? $ticket['subject'] : '') ?></span></td>
                                            <td><?= esc($show(isset($ticket['product_name']) ? $ticket['product_name'] : '')) ?></td>
                                            <td><?= esc($show(isset($ticket['priority']) ? $ticket['priority'] : '')) ?></td>
                                            <td><span class="cs-cd-badge"><?= esc($show(isset($ticket['status']) ? $ticket['status'] : '')) ?></span></td>
                                            <td><?= esc($assignment !== '' ? $assignment : 'Unassigned') ?></td>
                                            <td><?= esc($show(isset($ticket['updated_at']) ? $ticket['updated_at'] : '')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($ticketQuery === '' && $ticketStatus === '' && $ticketTotal > count($customerTickets)): ?>
                            <p class="cs-cd-note">Showing the <?= count($customerTickets) ?> most recently updated authorized tickets of <?= (int) $ticketTotal ?>.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
                </div>
            </div>
        </article>
    </section>

    <section class="cs-cd-panel" id="cs-cd-panel-portal" role="tabpanel" aria-labelledby="cs-cd-tab-portal" <?= $activeTab === 'portal' ? '' : 'hidden' ?>>
        <article class="cs-cd-card">
            <h2>Portal Access</h2>
            <div class="cs-cd-body">
                <?php $portalAccessError = session()->getFlashdata('customer_support_error'); ?>
                <?php $portalAccessSuccess = session()->getFlashdata('customer_support_success'); ?>
                <?php if ($portalAccessError): ?><div class="cs-cd-alert"><?= esc($portalAccessError) ?></div><?php endif; ?>
                <?php if ($portalAccessSuccess): ?><div class="cs-cd-alert"><?= esc($portalAccessSuccess) ?></div><?php endif; ?>
                <div id="csCdPortal">
                <?php if ($csCdJson !== ''): ?>
                    <div class="cs-cd-empty"><strong>Loading portal access…</strong></div>
                <?php elseif (empty($portalIdentities)): ?>
                    <div class="cs-cd-empty"><strong>No portal identity</strong><span>No portal identity is linked to this customer yet.</span></div>
                <?php else: ?>
                    <?php foreach ($portalIdentities as $portalIdentity): ?>
                        <?php
                        $mapped = isset($portalIdentity['mapped_branch_ids']) && is_array($portalIdentity['mapped_branch_ids'])
                            ? $portalIdentity['mapped_branch_ids']
                            : array();
                        $mappedLookup = array();
                        foreach ($mapped as $mappedBranchId) {
                            $mappedLookup[(int) $mappedBranchId] = true;
                        }
                        $currentScope = isset($portalIdentity['access_scope']) ? (string) $portalIdentity['access_scope'] : 'OWN';
                        $effectiveRole = isset($portalIdentity['effective_role']) ? strtoupper((string) $portalIdentity['effective_role']) : 'CUSTOMER';
                        $assignedRole = isset($portalIdentity['assigned_role']) ? strtoupper((string) $portalIdentity['assigned_role']) : 'CUSTOMER';
                        $mappedLabels = array();
                        foreach ($portalBranches as $branchChoice) {
                            if (!empty($mappedLookup[(int) $branchChoice['id']])) {
                                $mappedLabels[] = $branchChoice['label'];
                            }
                        }
                        ?>
                        <div class="cs-cd-person">
                            <h3><?= esc(isset($portalIdentity['display_name']) && $portalIdentity['display_name'] !== '' ? $portalIdentity['display_name'] : $portalIdentity['factor_user_id']) ?></h3>
                            <div class="cs-cd-facts">
                                <div><label>E-Factor user</label><div><?= esc($portalIdentity['factor_user_id']) ?></div></div>
                                <div><label>Email</label><div><?= esc($show(isset($portalIdentity['email']) ? $portalIdentity['email'] : '')) ?></div></div>
                                <div><label>Customer company</label><div><?= esc(isset($portalAccess['company_name']) ? $portalAccess['company_name'] : '') ?></div></div>
                                <div><label>Customer factor brand</label><div><?= (int) $portalIdentity['factor_brand_id'] ?></div></div>
                                <div><label>Effective role</label><div><?= esc(isset($portalRoleLabels[$effectiveRole]) ? $portalRoleLabels[$effectiveRole] : $effectiveRole) ?></div></div>
                                <div><label>Assigned role</label><div><?= esc(isset($portalRoleLabels[$assignedRole]) ? $portalRoleLabels[$assignedRole] : $assignedRole) ?><?php if ($effectiveRole === 'COMPANY_OWNER'): ?> · owner authority is derived from E-Factor<?php endif; ?></div></div>
                                <div><label>Access scope</label><div><?= esc(isset($portalScopeLabels[$currentScope]) ? $portalScopeLabels[$currentScope] : $currentScope) ?></div></div>
                            </div>
                            <?php if ($canCustomerEdit): ?>
                                <form method="post" action="<?= esc(site_url('customer-support/customers/' . (int) $customer['id'] . '/portal-access')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="portal_identity_id" value="<?= (int) $portalIdentity['id'] ?>">
                                    <input type="hidden" name="sync_branches" value="1">
                                    <div class="cs-cd-group">
                                        <h4>Assigned role</h4>
                                        <?php if ($effectiveRole === 'COMPANY_OWNER'): ?>
                                            <p class="cs-cd-note">Company Owner is derived from E-Factor brand ownership and cannot be assigned or cleared here.</p>
                                            <input type="hidden" name="assigned_customer_role" value="<?= esc($assignedRole, 'attr') ?>">
                                        <?php else: ?>
                                            <?php foreach (array('CUSTOMER' => 'Customer', 'COMPANY_ADMIN' => 'Company Admin') as $roleValue => $roleLabel): ?>
                                                <label class="cs-cd-choice">
                                                    <input type="radio" name="assigned_customer_role" value="<?= esc($roleValue, 'attr') ?>" <?= $assignedRole === $roleValue ? 'checked' : '' ?>>
                                                    <span><?= esc($roleLabel) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cs-cd-group">
                                        <h4>Visibility</h4>
                                        <?php foreach ($portalScopeLabels as $scopeValue => $scopeLabel): ?>
                                            <label class="cs-cd-choice">
                                                <input type="radio" name="access_scope" value="<?= esc($scopeValue, 'attr') ?>" <?= $currentScope === $scopeValue ? 'checked' : '' ?>>
                                                <span><?= esc($scopeLabel) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="cs-cd-group">
                                        <h4>Allowed branches / sites</h4>
                                        <?php if (empty($portalBranches)): ?>
                                            <p class="cs-cd-note">No active customer branches are available.</p>
                                        <?php else: ?>
                                            <?php foreach ($portalBranches as $branchChoice): ?>
                                                <label class="cs-cd-choice">
                                                    <input type="checkbox" name="branches[]" value="<?= (int) $branchChoice['id'] ?>" <?= in_array((int) $branchChoice['id'], array_map('intval', $mapped), true) ? 'checked' : '' ?>>
                                                    <span><?= esc($branchChoice['label']) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cs-cd-actions" style="margin-top:14px">
                                        <button class="cs-cd-button primary" type="submit">Save Portal Access</button>
                                    </div>
                                </form>
                                <?php if ($effectiveRole === 'COMPANY_OWNER'): ?>
                                    <p class="cs-cd-note">Company Owner portal access cannot be deactivated from Customer Support.</p>
                                <?php else: ?>
                                    <form method="post" action="<?= esc(site_url('customer-support/customers/' . (int) $customer['id'] . '/portal-identities/' . (int) $portalIdentity['id'] . '/deactivate')) ?>" style="margin-top:8px" onsubmit="return window.confirm('Deactivate portal access for this user? They will lose Customer Support portal access. Their customer record is not deleted, their E-Factor account is not deleted, and historical tickets remain unchanged.');">
                                        <?= csrf_field() ?>
                                        <button class="cs-cd-button" type="submit">Deactivate Portal Access</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="cs-cd-group">
                                    <h4>Allowed branches / sites</h4>
                                    <div class="cs-cd-value"><?= esc(empty($mappedLabels) ? 'Not specified' : implode(', ', $mappedLabels)) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php
                $portalLink = isset($portalAccess['link']) && is_array($portalAccess['link']) ? $portalAccess['link'] : array();
                $portalLinkUsers = isset($portalLink['eligible_users']) && is_array($portalLink['eligible_users'])
                    ? $portalLink['eligible_users']
                    : array();
                ?>
                <?php if (isset($portalLink['available']) && empty($portalLink['available']) && !empty($portalLink['message'])): ?>
                    <p class="cs-cd-note"><?= esc($portalLink['message']) ?></p>
                <?php elseif (!empty($portalLink['available']) && $canCustomerEdit): ?>
                    <?php if (!empty($portalLink['all_linked'])): ?>
                        <p class="cs-cd-note">All eligible E-Factor users are already linked.</p>
                    <?php elseif (empty($portalLinkUsers)): ?>
                        <p class="cs-cd-note">No eligible E-Factor users are available for this company.</p>
                    <?php else: ?>
                        <form method="post" action="<?= esc(site_url('customer-support/customers/' . (int) $customer['id'] . '/portal-identities/link')) ?>">
                            <?= csrf_field() ?>
                            <div class="cs-cd-group">
                                <h4><label for="cs-portal-factor-user">E-Factor user</label></h4>
                                <select class="cs-cd-select" id="cs-portal-factor-user" name="factor_user_id">
                                    <?php foreach ($portalLinkUsers as $portalUser): ?>
                                        <option value="<?= (int) $portalUser['factor_user_id'] ?>">
                                            <?= esc($portalUser['display_name']) ?><?php if (!empty($portalUser['email'])): ?> (<?= esc($portalUser['email']) ?>)<?php endif; ?> — <?= (int) $portalUser['factor_user_id'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="cs-cd-actions" style="margin-top:14px">
                                <button class="cs-cd-button primary" type="submit">Link E-Factor User</button>
                            </div>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
                </div>
            </div>
        </article>
    </section>

    <section class="cs-cd-panel" id="cs-cd-panel-activity" role="tabpanel" aria-labelledby="cs-cd-tab-activity" <?= $activeTab === 'activity' ? '' : 'hidden' ?>>
        <article class="cs-cd-card">
            <h2>Activity</h2>
            <div class="cs-cd-body">
                <div id="csCdActivity">
                <?php if ($csCdJson !== ''): ?>
                    <div class="cs-cd-empty"><strong>Loading activity…</strong></div>
                <?php elseif (!$canViewTickets): ?>
                    <div class="cs-cd-empty"><strong>Activity is unavailable</strong><span>Ticket activity follows the same permission as ticket view.</span></div>
                <?php elseif (empty($customerActivities)): ?>
                    <div class="cs-cd-empty"><strong>No activity</strong><span>No authorized ticket activity is recorded for this customer.</span></div>
                <?php else: ?>
                    <?php foreach ($customerActivities as $activity): ?>
                        <?php $activityNumber = isset($activity['ticket_number']) ? (string) $activity['ticket_number'] : ''; ?>
                        <div class="cs-cd-activity">
                            <div>
                                <strong><?= esc($activityLabel(isset($activity['activity_type']) ? $activity['activity_type'] : '')) ?></strong>
                                <div class="cs-cd-note"><?= esc(isset($activity['description']) ? $activity['description'] : '') ?></div>
                                <?php if ($activityNumber !== ''): ?>
                                    <a href="<?= esc(site_url('customer-support/tickets/' . rawurlencode($activityNumber))) ?>"><?= esc($activityNumber) ?></a>
                                    <?php if (!empty($activity['status'])): ?><span class="cs-cd-note"> · <?= esc($activity['status']) ?></span><?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <time><?= esc(isset($activity['created_at']) ? $activity['created_at'] : '') ?></time>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                </div>
            </div>
        </article>
    </section>
</div>

<script>
(function () {
    var customerId = <?= $csCdJson !== '' ? '0' : json_encode(isset($customer['id']) ? (int) $customer['id'] : 0) ?>;
    var customer = <?= $csCdJson !== '' ? '{}' : json_encode($customer, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var csCdEndpoint = <?= json_encode($csCdJson) ?>;
    var baseUrl = <?= json_encode(site_url('customer-support/customers')) ?>;
    var tabs = document.querySelectorAll('[data-cs-tab]');

    function showTab(name) {
        for (var i = 0; i < tabs.length; i++) {
            var selected = tabs[i].getAttribute('data-cs-tab') === name;
            tabs[i].setAttribute('aria-selected', selected ? 'true' : 'false');
            var panel = document.getElementById(tabs[i].getAttribute('aria-controls'));
            if (panel) {
                if (selected) {
                    panel.removeAttribute('hidden');
                } else {
                    panel.setAttribute('hidden', 'hidden');
                }
            }
        }
    }

    for (var i = 0; i < tabs.length; i++) {
        tabs[i].addEventListener('click', function () {
            showTab(this.getAttribute('data-cs-tab'));
        });
    }

    window.CSCustomerDetail = {
        edit: function () {
            window.location.href = baseUrl + '?edit=' + encodeURIComponent(customerId);
        },
        remove: async function () {
            if (!window.confirm('Delete ' + (customer.name || 'this customer') + '? This will deactivate the customer.')) {
                return;
            }
            try {
                var response = await fetch(baseUrl + '/' + encodeURIComponent(customerId) + '/delete', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': <?= json_encode(csrf_hash()) ?>
                    }
                });
                var result = await response.json();
                if (!result.success) {
                    throw new Error(result.message || 'Unable to delete customer.');
                }
                window.location.href = baseUrl;
            } catch (error) {
                alert(error.message || 'Unable to delete customer.');
            }
        }
    };

    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function dash(value) {
        var clean = value == null ? '' : String(value).trim();
        return clean === '' ? '—' : text(clean);
    }
    if (csCdEndpoint) {
        fetch(csCdEndpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                if (!payload || payload.success !== true || !payload.data || !payload.data.customer) {
                    document.getElementById('csCdName').textContent = 'Customer';
                    document.getElementById('csCdTickets').innerHTML = '<div class="cs-cd-empty"><strong>Customer details could not be loaded.</strong><span>Navigation and the other tabs remain available.</span></div>';
                    document.getElementById('csCdPortal').innerHTML = '';
                    document.getElementById('csCdActivity').innerHTML = '';
                    return;
                }
                var data = payload.data;
                customer = data.customer;
                customerId = parseInt(customer.id, 10) || 0;
                var companies = data.companies || [];
                var companyName = 'No company assigned';
                var factorBrand = '';
                companies.forEach(function (company) {
                    if (String(company.id) === String(customer.customer_company_id || '')) {
                        companyName = company.name || companyName;
                        if (parseInt(company.factor_brand_id, 10) > 0) factorBrand = String(parseInt(company.factor_brand_id, 10));
                    }
                });
                var portal = data.portalAccess || {};
                var identities = portal.identities || [];
                var linked = identities[0] ? ((identities[0].display_name || '') + (identities[0].factor_user_id ? ' · ' + identities[0].factor_user_id : '')).trim() : '';
                var parts = String(customer.name || 'Customer').split(/\s+/);
                var initials = '';
                parts.forEach(function (part) { if (part && initials.length < 2) initials += part.charAt(0).toUpperCase(); });
                document.getElementById('csCdAvatar').textContent = initials || 'C';
                document.getElementById('csCdName').textContent = customer.name || 'Customer';
                var status = customer.status || 'Active';
                var statusNode = document.getElementById('csCdStatus');
                statusNode.textContent = status;
                statusNode.className = 'cs-cd-badge ' + (String(status).toLowerCase() === 'active' ? 'is-active' : 'is-inactive');
                document.getElementById('csCdCode').textContent = customer.customer_code || 'No customer code';
                document.getElementById('csCdEmail').textContent = customer.email || 'No email';
                document.getElementById('csCdCompany').textContent = companyName;
                document.getElementById('csCdFactor').textContent = linked ? ('E-Factor ' + linked) : 'No linked E-Factor user';
                document.getElementById('csCdFactName').textContent = customer.name || 'Customer';
                document.getElementById('csCdFactCode').textContent = customer.customer_code || '—';
                document.getElementById('csCdFactEmail').textContent = customer.email || '—';
                document.getElementById('csCdFactPhone').textContent = customer.phone || '—';
                document.getElementById('csCdFactStatus').textContent = status;
                document.getElementById('csCdFactBrand').textContent = customer.brand_id || '—';
                document.getElementById('csCdFactCreated').textContent = customer.created_at || '—';
                document.getElementById('csCdFactUpdated').textContent = customer.updated_at || '—';
                document.getElementById('csCdFactCompany').textContent = companyName;
                document.getElementById('csCdFactFactorBrand').textContent = factorBrand || '—';
                document.getElementById('csCdFactLinked').textContent = linked || '—';
                document.getElementById('csCdFactIdentities').textContent = String(identities.length);
                var counts = data.customerTicketCounts || {};
                var total = parseInt(counts.All, 10) || 0;
                var open = (parseInt(counts.New, 10) || 0) + (parseInt(counts.Open, 10) || 0) + (parseInt(counts['In Progress'], 10) || 0) + (parseInt(counts['Pending Customer'], 10) || 0);
                var resolved = (parseInt(counts.Resolved, 10) || 0) + (parseInt(counts.Closed, 10) || 0);
                var totalNode = document.getElementById('csCdTicketTotal');
                if (totalNode && data.canViewTickets) {
                    totalNode.textContent = String(total);
                    document.getElementById('csCdTicketOpen').textContent = String(open);
                    document.getElementById('csCdTicketResolved').textContent = String(resolved);
                }
                var ticketBase = <?= json_encode(site_url('customer-support/tickets')) ?>;
                var tickets = data.customerTickets || [];
                var ticketHtml = '';
                if (!data.canViewTickets) {
                    ticketHtml = '<div class="cs-cd-empty"><strong>Tickets are unavailable</strong><span>This account does not have ticket view permission.</span></div>';
                } else {
                    if (data.customerTicketError) ticketHtml += '<div class="cs-cd-alert">' + text(data.customerTicketError) + '</div>';
                    ticketHtml += '<form class="cs-cd-filters" method="get" action="' + text(baseUrl) + '/view/' + customerId + '"><input type="hidden" name="tab" value="tickets"><input type="search" name="ticket_q" value="' + text(data.ticketQuery || '') + '" placeholder="Search ticket number or subject" maxlength="120"><select name="ticket_status"><option value="">All statuses</option>';
                    ['New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed'].forEach(function (statusOption) {
                        ticketHtml += '<option value="' + text(statusOption) + '"' + (data.ticketStatus === statusOption ? ' selected' : '') + '>' + text(statusOption) + '</option>';
                    });
                    ticketHtml += '</select><button class="cs-cd-button" type="submit">Filter</button></form>';
                    if (!tickets.length) {
                        ticketHtml += '<div class="cs-cd-empty"><strong>No tickets</strong><span>No authorized tickets match this customer.</span></div>';
                    } else {
                        ticketHtml += '<div class="cs-cd-table-wrap"><table class="cs-cd-table"><thead><tr><th>Ticket</th><th>Subject</th><th>Product</th><th>Priority</th><th>Status</th><th>Assignment</th><th>Updated</th></tr></thead><tbody>';
                        tickets.forEach(function (ticket) {
                            var number = ticket.ticket_number || '';
                            var assignment = ((ticket.team_name || '') + (ticket.agent_name ? ' · ' + ticket.agent_name : '')).trim();
                            ticketHtml += '<tr><td>' + (number ? '<a href="' + text(ticketBase) + '/' + encodeURIComponent(number) + '">' + text(number) + '</a>' : '—') + '</td><td><span class="cs-cd-subject">' + text(ticket.subject || '') + '</span></td><td>' + dash(ticket.product_name) + '</td><td>' + dash(ticket.priority) + '</td><td><span class="cs-cd-badge">' + dash(ticket.status) + '</span></td><td>' + text(assignment || 'Unassigned') + '</td><td>' + dash(ticket.updated_at) + '</td></tr>';
                        });
                        ticketHtml += '</tbody></table></div>';
                        if (!data.ticketQuery && !data.ticketStatus && total > tickets.length) {
                            ticketHtml += '<p class="cs-cd-note">Showing the ' + tickets.length + ' most recently updated authorized tickets of ' + total + '.</p>';
                        }
                    }
                }
                document.getElementById('csCdTickets').innerHTML = ticketHtml;
                var csrf = <?= json_encode(csrf_field()) ?>;
                var scopeLabels = { OWN: 'Own tickets only', BRANCH: 'Selected branches', COMPANY: 'Entire company' };
                var roleLabels = { CUSTOMER: 'Customer', COMPANY_ADMIN: 'Company Admin', COMPANY_OWNER: 'Company Owner' };
                var portalHtml = '';
                if (!identities.length) {
                    portalHtml = '<div class="cs-cd-empty"><strong>No portal identity</strong><span>No portal identity is linked to this customer yet.</span></div>';
                }
                identities.forEach(function (identity) {
                    var scope = identity.access_scope || 'OWN';
                    var effective = String(identity.effective_role || 'CUSTOMER').toUpperCase();
                    var assigned = String(identity.assigned_role || 'CUSTOMER').toUpperCase();
                    var mapped = identity.mapped_branch_ids || [];
                    portalHtml += '<div class="cs-cd-person"><h3>' + text(identity.display_name || identity.factor_user_id || '') + '</h3><div class="cs-cd-facts"><div><label>E-Factor user</label><div>' + text(identity.factor_user_id || '') + '</div></div><div><label>Email</label><div>' + dash(identity.email) + '</div></div><div><label>Customer company</label><div>' + text(portal.company_name || '') + '</div></div><div><label>Customer factor brand</label><div>' + text(identity.factor_brand_id || '') + '</div></div><div><label>Effective role</label><div>' + text(roleLabels[effective] || effective) + '</div></div><div><label>Assigned role</label><div>' + text(roleLabels[assigned] || assigned) + (effective === 'COMPANY_OWNER' ? ' · owner authority is derived from E-Factor' : '') + '</div></div><div><label>Access scope</label><div>' + text(scopeLabels[scope] || scope) + '</div></div></div>';
                    if (data.canCustomerEdit) {
                        portalHtml += '<form method="post" action="' + text(baseUrl) + '/' + customerId + '/portal-access">' + csrf + '<input type="hidden" name="portal_identity_id" value="' + (parseInt(identity.id, 10) || 0) + '"><input type="hidden" name="sync_branches" value="1">';
                        portalHtml += '<div class="cs-cd-group"><h4>Assigned role</h4>';
                        if (effective === 'COMPANY_OWNER') {
                            portalHtml += '<p class="cs-cd-note">Company Owner is derived from E-Factor brand ownership and cannot be assigned or cleared here.</p><input type="hidden" name="assigned_customer_role" value="' + text(assigned) + '">';
                        } else {
                            ['CUSTOMER', 'COMPANY_ADMIN'].forEach(function (roleValue) {
                                portalHtml += '<label class="cs-cd-choice"><input type="radio" name="assigned_customer_role" value="' + roleValue + '"' + (assigned === roleValue ? ' checked' : '') + '><span>' + text(roleLabels[roleValue]) + '</span></label>';
                            });
                        }
                        portalHtml += '</div><div class="cs-cd-group"><h4>Visibility</h4>';
                        Object.keys(scopeLabels).forEach(function (scopeValue) {
                            portalHtml += '<label class="cs-cd-choice"><input type="radio" name="access_scope" value="' + scopeValue + '"' + (scope === scopeValue ? ' checked' : '') + '><span>' + text(scopeLabels[scopeValue]) + '</span></label>';
                        });
                        portalHtml += '</div><div class="cs-cd-group"><h4>Allowed branches / sites</h4>';
                        var branches = portal.branches || [];
                        if (!branches.length) {
                            portalHtml += '<p class="cs-cd-note">No active customer branches are available.</p>';
                        } else {
                            branches.forEach(function (branch) {
                                var checked = mapped.map(String).indexOf(String(branch.id)) !== -1;
                                portalHtml += '<label class="cs-cd-choice"><input type="checkbox" name="branches[]" value="' + (parseInt(branch.id, 10) || 0) + '"' + (checked ? ' checked' : '') + '><span>' + text(branch.label || '') + '</span></label>';
                            });
                        }
                        portalHtml += '</div><div class="cs-cd-actions" style="margin-top:14px"><button class="cs-cd-button primary" type="submit">Save Portal Access</button></div></form>';
                        if (effective === 'COMPANY_OWNER') {
                            portalHtml += '<p class="cs-cd-note">Company Owner portal access cannot be deactivated from Customer Support.</p>';
                        } else {
                            portalHtml += '<form method="post" action="' + text(baseUrl) + '/' + customerId + '/portal-identities/' + (parseInt(identity.id, 10) || 0) + '/deactivate" style="margin-top:8px" onsubmit="return window.confirm(\'Deactivate portal access for this user? They will lose Customer Support portal access. Their customer record is not deleted, their E-Factor account is not deleted, and historical tickets remain unchanged.\');">' + csrf + '<button class="cs-cd-button" type="submit">Deactivate Portal Access</button></form>';
                        }
                    }
                    portalHtml += '</div>';
                });
                var link = portal.link || {};
                if (link.available === false && link.message) {
                    portalHtml += '<p class="cs-cd-note">' + text(link.message) + '</p>';
                } else if (link.available && data.canCustomerEdit) {
                    var users = link.eligible_users || [];
                    if (link.all_linked) {
                        portalHtml += '<p class="cs-cd-note">All eligible E-Factor users are already linked.</p>';
                    } else if (!users.length) {
                        portalHtml += '<p class="cs-cd-note">No eligible E-Factor users are available for this company.</p>';
                    } else {
                        portalHtml += '<form method="post" action="' + text(baseUrl) + '/' + customerId + '/portal-identities/link">' + csrf + '<div class="cs-cd-group"><h4><label for="cs-portal-factor-user">E-Factor user</label></h4><select class="cs-cd-select" id="cs-portal-factor-user" name="factor_user_id">';
                        users.forEach(function (user) {
                            portalHtml += '<option value="' + (parseInt(user.factor_user_id, 10) || 0) + '">' + text(user.display_name || '') + (user.email ? ' (' + user.email + ')' : '') + ' — ' + text(user.factor_user_id || '') + '</option>';
                        });
                        portalHtml += '</select></div><div class="cs-cd-actions" style="margin-top:14px"><button class="cs-cd-button primary" type="submit">Link E-Factor User</button></div></form>';
                    }
                }
                document.getElementById('csCdPortal').innerHTML = portalHtml;
                var activities = data.customerActivities || [];
                var activityHtml = '';
                if (!data.canViewTickets) {
                    activityHtml = '<div class="cs-cd-empty"><strong>Activity is unavailable</strong><span>Ticket activity follows the same permission as ticket view.</span></div>';
                } else if (!activities.length) {
                    activityHtml = '<div class="cs-cd-empty"><strong>No activity</strong><span>No authorized ticket activity is recorded for this customer.</span></div>';
                } else {
                    var labels = { 'ticket.created': 'Ticket created', 'ticket.status_changed': 'Status changed', 'ticket.assigned': 'Assignment changed', 'ticket.reply_added': 'Reply added', 'ticket.customer_reply': 'Customer reply', 'ticket.closed': 'Ticket closed', 'ticket.reopened': 'Ticket reopened', 'ticket.resolved': 'Ticket resolved' };
                    activities.forEach(function (activity) {
                        var type = activity.activity_type || '';
                        var label = labels[type] || type.replace(/^ticket\./, '').replace(/[_.]/g, ' ');
                        var number = activity.ticket_number || '';
                        activityHtml += '<div class="cs-cd-activity"><div><strong>' + text(label) + '</strong><div class="cs-cd-note">' + text(activity.description || '') + '</div>' + (number ? '<a href="' + text(ticketBase) + '/' + encodeURIComponent(number) + '">' + text(number) + '</a>' : '') + (activity.status ? '<span class="cs-cd-note"> · ' + text(activity.status) + '</span>' : '') + '</div><time>' + text(activity.created_at || '') + '</time></div>';
                    });
                }
                document.getElementById('csCdActivity').innerHTML = activityHtml;
            })
            .catch(function () {
                document.getElementById('csCdTickets').innerHTML = '<div class="cs-cd-empty"><strong>Customer details could not be loaded.</strong></div>';
            });
    }
})();
</script>
