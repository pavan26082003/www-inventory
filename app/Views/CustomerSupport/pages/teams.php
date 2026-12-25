<?php

$csTeamJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$teams = isset($teams)
    ? $teams
    : array();

$teamFilters = isset($teamFilters)
    ? $teamFilters
    : array();


$authorization =
    isset($authorization)
    && is_array($authorization)
        ? $authorization
        : array();

$authorizationPermissions =
    isset($authorization['permissions'])
    && is_array($authorization['permissions'])
        ? $authorization['permissions']
        : array('__all__' => true);

$authorizationAll =
    !empty($authorization['compatibility_mode'])
    || !empty($authorizationPermissions['__all__']);

$canUiPermission =
    function ($permissionKey) use (
        $authorizationAll,
        $authorizationPermissions
    ) {
        return $authorizationAll
            || !empty(
                $authorizationPermissions[
                    $permissionKey
                ]
            );
    };

$canTeamManage = $canUiPermission('team.manage');

$products = isset($teamFilters['products'])
    ? $teamFilters['products']
    : array();

$productOptions = isset($teamFilters['product_options']) && is_array($teamFilters['product_options'])
    ? $teamFilters['product_options']
    : array();

$branchOptions = isset($teamFilters['branch_options']) && is_array($teamFilters['branch_options'])
    ? $teamFilters['branch_options']
    : array();
if (isset($branchOptions['branches']) && is_array($branchOptions['branches'])) {
    $branchOptions = $branchOptions['branches'];
}

$teamLevels = isset($teamFilters['team_levels']) && is_array($teamFilters['team_levels'])
    ? $teamFilters['team_levels']
    : array(
        array('value' => 'l1', 'label' => 'L1 — First Level Support'),
        array('value' => 'l2', 'label' => 'L2 — Technical Support'),
        array('value' => 'l3', 'label' => 'L3 — Advanced Support'),
        array('value' => 'development', 'label' => 'Development'),
        array('value' => 'general', 'label' => 'General / Other')
    );

$actorCompanyWide = !empty($teamFilters['actor_company_wide']);

$statuses = isset($teamFilters['statuses'])
    ? $teamFilters['statuses']
    : array();

$people = isset($teamFilters['people'])
    && is_array($teamFilters['people'])
        ? $teamFilters['people']
        : array();

?>


<style>

/* ============================================================
   TEAMS PAGE
   ============================================================ */

.cs-teams-page {
    width: 100%;
}


/* ============================================================
   HEADER
   ============================================================ */

.cs-teams-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 20px;
}

.cs-teams-title {
    margin: 0;
    color: var(--cs-text);
    font-size: 26px;
    line-height: 1.2;
    font-weight: 700;
}

.cs-teams-description {
    margin: 6px 0 0;
    color: var(--cs-text-muted);
    font-size: 14px;
    line-height: 1.5;
}

.cs-teams-actions {
    display: flex;
    gap: 8px;
}

.cs-teams-btn {
    height: 36px;
    padding: 0 13px;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #475569;
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.cs-teams-btn:hover {
    background: #f8fafc;
}

.cs-teams-btn-primary {
    border-color: var(--cs-brand);
    background: var(--cs-brand);
    color: #ffffff;
}

.cs-teams-btn-primary:hover {
    background: var(--cs-brand-strong);
}


/* ============================================================
   SUMMARY
   ============================================================ */

.cs-teams-summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 16px;
}

.cs-team-summary-card {
    padding: 14px;
    border: 1px solid #e4e9f2;
    border-radius: 12px;
    background: var(--cs-surface);
}

.cs-team-summary-label {
    color: #94a3b8;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}

.cs-team-summary-value {
    margin-top: 6px;
    color: var(--cs-text);
    font-size: 22px;
    font-weight: 700;
}


/* ============================================================
   FILTER
   ============================================================ */

.cs-team-filter {
    display: grid;
    grid-template-columns: 1fr 180px 150px auto;
    gap: 8px;
    padding: 14px;
    margin-bottom: 14px;
    border: 1px solid #e4e9f2;
    border-radius: 12px;
    background: var(--cs-surface);
}

.cs-team-search,
.cs-team-select {
    height: 36px;
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #475569;
    font-family: inherit;
    font-size: 12.5px;
    outline: none;
}

.cs-team-search {
    padding: 0 11px;
}

.cs-team-select {
    padding: 0 9px;
}

.cs-team-search:focus,
.cs-team-select:focus {
    border-color: var(--cs-brand-soft-2);
}

.cs-team-reset {
    height: 36px;
    padding: 0 11px;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    background: var(--cs-surface);
    color: var(--cs-text-muted);
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}

.cs-team-reset:hover {
    background: #f8fafc;
}


/* ============================================================
   TABLE
   ============================================================ */

.cs-team-table-card {
    overflow: hidden;
    border: 1px solid #e4e9f2;
    border-radius: 14px;
    background: var(--cs-surface);
}

.cs-team-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.cs-team-table {
    width: 100%;
    min-width: 900px;
    border-collapse: collapse;
}

.cs-team-table th {
    height: 42px;
    padding: 0 13px;
    border-bottom: 1px solid #e4e9f2;
    background: #f8fafc;
    color: #94a3b8;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .045em;
    text-align: left;
    text-transform: uppercase;
}

.cs-team-table td {
    padding: 13px;
    border-bottom: 1px solid #f1f5f9;
    color: #475569;
    font-size: 12.5px;
    vertical-align: middle;
}

.cs-team-table tbody tr {
    cursor: pointer;
}

.cs-team-table tbody tr:hover {
    background: #f8fbff;
}

.cs-team-table tbody tr:last-child td {
    border-bottom: 0;
}

.cs-team-name {
    color: #1e293b;
    font-size: 13px;
    font-weight: 700;
}

.cs-team-id {
    margin-top: 3px;
    color: #94a3b8;
    font-size: 11px;
}

.cs-team-description {
    max-width: 300px;
    color: var(--cs-text-muted);
    font-size: 12px;
    line-height: 1.4;
}

.cs-team-product {
    display: inline-flex;
    padding: 4px 8px;
    border-radius: 999px;
    background: var(--cs-brand-soft);
    color: var(--cs-brand);
    font-size: 11px;
    font-weight: 700;
}

.cs-team-number {
    color: #334155;
    font-size: 13px;
    font-weight: 700;
}

.cs-team-status {
    display: inline-flex;
    padding: 4px 8px;
    border-radius: 999px;
    background: #ecfdf5;
    color: #047857;
    font-size: 11px;
    font-weight: 700;
}

.cs-team-status.inactive {
    background: #f1f5f9;
    color: var(--cs-text-muted);
}


/* ============================================================
   EMPTY STATE
   ============================================================ */

.cs-team-empty {
    display: none;
    padding: 50px 20px;
    text-align: center;
}

.cs-team-empty-title {
    color: #334155;
    font-size: 14px;
    font-weight: 700;
}

.cs-team-empty-description {
    margin-top: 5px;
    color: #94a3b8;
    font-size: 12.5px;
}


/* ============================================================
   CREATE TEAM MODAL
   ============================================================ */

.cs-create-team-overlay {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, 0.45);
    backdrop-filter: blur(4px);
}

.cs-create-team-overlay.is-open {
    display: flex;
}

.cs-create-team-modal {
    width: min(560px, 100%);
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 18px;
    background: var(--cs-surface);
    box-shadow: 0 25px 60px rgba(15, 23, 42, 0.22);
}

.cs-create-team-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #eef1f7;
}

.cs-create-team-heading {
    min-width: 0;
}

.cs-create-team-title {
    margin: 0;
    color: var(--cs-text);
    font-size: 18px;
    line-height: 1.3;
    font-weight: 700;
}

.cs-create-team-modal-description {
    margin: 5px 0 0;
    color: var(--cs-text-muted);
    font-size: 12.5px;
    line-height: 1.5;
}

.cs-create-team-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    flex: 0 0 30px;
    border: 0;
    border-radius: 10px;
    background: #f8fafc;
    color: var(--cs-text-muted);
    font-size: 19px;
    line-height: 1;
    cursor: pointer;
}

.cs-create-team-close:hover {
    background: #f1f5f9;
    color: var(--cs-text);
}

.cs-create-team-body {
    padding: 20px 22px;
}

.cs-create-team-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.cs-create-team-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.cs-create-team-field.full {
    grid-column: 1 / -1;
}

.cs-create-team-label {
    color: #334155;
    font-size: 12.5px;
    font-weight: 700;
}

.cs-create-team-input,
.cs-create-team-select,
.cs-create-team-textarea {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #d3dbe8;
    border-radius: 12px;
    background: var(--cs-surface);
    color: var(--cs-text);
    font-family: inherit;
    font-size: 13px;
    outline: none;
}

.cs-create-team-input,
.cs-create-team-select {
    height: 38px;
    padding: 0 11px;
}

.cs-create-team-textarea {
    min-height: 90px;
    padding: 10px 11px;
    resize: vertical;
}

.cs-create-team-input::placeholder,
.cs-create-team-textarea::placeholder {
    color: #94a3b8;
}

.cs-create-team-input:focus,
.cs-create-team-select:focus,
.cs-create-team-textarea:focus {
    border-color: var(--cs-brand);
    box-shadow: 0 0 0 3px var(--cs-brand-ring);
}

.cs-create-team-checkbox {
    display: flex;
    align-items: center;
    gap: 9px;
    min-height: 38px;
    padding: 0 11px;
    border: 1px solid #dfe5ee;
    border-radius: 12px;
    background: #f8fafc;
}

.cs-create-team-checkbox input {
    width: 15px;
    height: 15px;
    margin: 0;
}

.cs-create-team-checkbox span {
    color: #475569;
    font-size: 12.5px;
    font-weight: 600;
}

.cs-create-team-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 16px 22px;
    border-top: 1px solid #eef1f7;
    background: #fafafa;
}

.cs-create-team-btn {
    height: 36px;
    padding: 0 14px;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #475569;
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
}

.cs-create-team-btn:hover {
    background: #f8fafc;
}

.cs-create-team-btn-primary {
    border-color: var(--cs-brand);
    background: var(--cs-brand);
    color: #ffffff;
}

.cs-create-team-btn-primary:hover {
    border-color: var(--cs-brand-strong);
    background: var(--cs-brand-strong);
}


/* ============================================================
   RESPONSIVE
   ============================================================ */

@media (max-width: 900px) {

    .cs-teams-summary {
        grid-template-columns: repeat(2, 1fr);
    }

    .cs-team-filter {
        grid-template-columns: 1fr 1fr;
    }

}


@media (max-width: 650px) {

    .cs-teams-header {
        flex-direction: column;
    }

    .cs-teams-actions {
        width: 100%;
    }

    .cs-teams-btn {
        flex: 1;
    }

    .cs-teams-summary {
        grid-template-columns: 1fr;
    }

    .cs-team-filter {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 600px) {

    .cs-create-team-grid {
        grid-template-columns: 1fr;
    }

    .cs-create-team-field.full {
        grid-column: auto;
    }

    .cs-create-team-modal {
        max-height: 95vh;
        border-radius: 14px;
    }

}


</style>


<div class="cs-teams-page">

    <?php
    $csTeamsFlashSuccess = isset($customer_support_success) && $customer_support_success !== ''
        ? (string) $customer_support_success
        : (string) session()->getFlashdata('customer_support_success');
    $csTeamsFlashError = isset($customer_support_error) && $customer_support_error !== ''
        ? (string) $customer_support_error
        : (string) session()->getFlashdata('customer_support_error');
    ?>
    <?php if ($csTeamsFlashSuccess !== ''): ?>
        <div class="cs-team-flash cs-team-flash-success" role="status" style="margin:0 0 14px;padding:12px 14px;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:14px;">
            <?= esc($csTeamsFlashSuccess) ?>
        </div>
    <?php endif; ?>
    <?php if ($csTeamsFlashError !== ''): ?>
        <div class="cs-team-flash cs-team-flash-error" role="alert" style="margin:0 0 14px;padding:12px 14px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:14px;">
            <?= esc($csTeamsFlashError) ?>
        </div>
    <?php endif; ?>


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="cs-teams-header">


        <div>

            <h1 class="cs-teams-title">
                Support Teams
            </h1>

            <p class="cs-teams-description">
                Organize support agents into teams
                for product-based ticket handling.
            </p>

        </div>


        <div class="cs-teams-actions">


            <button
                type="button"
                class="cs-teams-btn"
                onclick="window.location.reload()"
            >
                Refresh
            </button>


            <?php if ($canTeamManage): ?>
                <button
                    type="button"
                    class="cs-teams-btn cs-teams-btn-primary"
                    onclick="createCustomerSupportTeam()"
                >
                    + Create Team
                </button>
            <?php endif; ?>


        </div>


    </div>


    <?php

    /*
    |--------------------------------------------------------------------------
    | Summary
    |--------------------------------------------------------------------------
    */

    if ($csTeamJson !== '') {
        $totalTeams = '…';
        $totalAgents = '…';
        $totalOpen = '…';
        $totalPending = '…';
    } else {
    $totalTeams = count($teams);

    $totalAgents = 0;

    $totalOpen = 0;

    $totalPending = 0;


    foreach ($teams as $team) {

        $totalAgents += isset($team['members_count'])
            ? (int) $team['members_count']
            : 0;

        $totalOpen += isset($team['open_tickets'])
            ? (int) $team['open_tickets']
            : 0;

        $totalPending += isset($team['pending_tickets'])
            ? (int) $team['pending_tickets']
            : 0;

    }
    }

    ?>


    <!-- =====================================================
         SUMMARY
         ===================================================== -->

    <div class="cs-teams-summary">


        <div class="cs-team-summary-card">

            <div class="cs-team-summary-label">
                Teams
            </div>

            <div class="cs-team-summary-value" id="csTeamTotal">
                <?= $totalTeams ?>
            </div>

        </div>


        <div class="cs-team-summary-card">

            <div class="cs-team-summary-label">
                Agents
            </div>

            <div class="cs-team-summary-value" id="csTeamAgents">
                <?= $totalAgents ?>
            </div>

        </div>


        <div class="cs-team-summary-card">

            <div class="cs-team-summary-label">
                Open Tickets
            </div>

            <div class="cs-team-summary-value" id="csTeamOpen">
                <?= $totalOpen ?>
            </div>

        </div>


        <div class="cs-team-summary-card">

            <div class="cs-team-summary-label">
                Pending
            </div>

            <div class="cs-team-summary-value" id="csTeamPending">
                <?= $totalPending ?>
            </div>

        </div>


    </div>


    <!-- =====================================================
         FILTERS
         ===================================================== -->

    <div class="cs-team-filter">


        <input
            type="search"
            id="csTeamSearch"
            class="cs-team-search"
            placeholder="Search teams..."
            oninput="filterCustomerSupportTeams()"
        >


        <select
            id="csTeamProduct"
            class="cs-team-select"
            onchange="filterCustomerSupportTeams()"
        >

            <option value="">
                All Products
            </option>


            <?php foreach ($products as $product): ?>

                <option value="<?= esc($product) ?>">
                    <?= esc($product) ?>
                </option>

            <?php endforeach; ?>


        </select>


        <select
            id="csTeamStatus"
            class="cs-team-select"
            onchange="filterCustomerSupportTeams()"
        >

            <option value="">
                All Status
            </option>


            <?php foreach ($statuses as $status): ?>

                <option value="<?= esc($status) ?>">
                    <?= esc($status) ?>
                </option>

            <?php endforeach; ?>


        </select>


        <button
            type="button"
            class="cs-team-reset"
            onclick="resetCustomerSupportTeamFilters()"
        >
            Reset
        </button>


    </div>


    <!-- =====================================================
         TEAMS TABLE
         ===================================================== -->

    <section class="cs-team-table-card">


        <div class="cs-team-table-wrapper">


            <table class="cs-team-table" data-cs-module="teams">


                <thead>

                    <tr>

                        <th data-cs-col="team">Team</th>
                        <th data-cs-col="level">Level</th>
                        <th data-cs-col="product">Products</th>
                        <th data-cs-col="branch">Branch Scope</th>
                        <th data-cs-col="agents">Members</th>
                        <th data-cs-col="status">Status</th>

                    </tr>

                </thead>


                <tbody id="csTeamTableBody">


                    <?php if ($csTeamJson !== ''): ?>
                        <tr><td colspan="7">Loading teams…</td></tr>
                    <?php else: foreach ($teams as $team): ?>


                        <tr
                            class="cs-team-row"
                            data-name="<?= esc(
                                isset($team['name'])
                                    ? $team['name']
                                    : ''
                            ) ?>"
                            data-id="<?= esc(
                                isset($team['id'])
                                    ? $team['id']
                                    : ''
                            ) ?>"
                            data-product="<?= esc(
                                isset($team['product'])
                                    ? $team['product']
                                    : ''
                            ) ?>"
                            data-status="<?= esc(
                                isset($team['status'])
                                    ? $team['status']
                                    : ''
                            ) ?>"
                            onclick="openCustomerSupportTeam(
                                '<?= esc(
                                    isset($team['id'])
                                        ? $team['id']
                                        : ''
                                ) ?>'
                            )"
                        >


                            <td>

                                <div class="cs-team-name">

                                    <?= esc(
                                        isset($team['name'])
                                            ? $team['name']
                                            : ''
                                    ) ?>

                                </div>


                                <div class="cs-team-id">

                                    <?= esc(
                                        isset($team['id'])
                                            ? $team['id']
                                            : ''
                                    ) ?>

                                </div>

                            </td>


                            <td>

                                <div class="cs-team-description">

                                    <?= esc(
                                        isset($team['description'])
                                            ? $team['description']
                                            : ''
                                    ) ?>

                                </div>

                            </td>


                            <td>

                                <span class="cs-team-product">

                                    <?= esc(
                                        isset($team['product'])
                                            ? $team['product']
                                            : 'General'
                                    ) ?>

                                </span>

                            </td>


                            <td>

                                <span class="cs-team-number">

                                    <?= isset($team['members_count'])
                                        ? esc($team['members_count'])
                                        : '0' ?>

                                </span>

                            </td>


                            <td>

                                <span class="cs-team-number">

                                    <?= isset($team['open_tickets'])
                                        ? esc($team['open_tickets'])
                                        : '0' ?>

                                </span>

                            </td>


                            <td>

                                <span class="cs-team-number">

                                    <?= isset($team['pending_tickets'])
                                        ? esc($team['pending_tickets'])
                                        : '0' ?>

                                </span>

                            </td>


                            <td>

                                <span
                                    class="cs-team-status<?= (
                                        isset($team['status']) &&
                                        strtolower(
                                            $team['status']
                                        ) === 'inactive'
                                    )
                                        ? ' inactive'
                                        : ''
                                    ?>"
                                >

                                    <?= esc(
                                        isset($team['status'])
                                            ? $team['status']
                                            : 'Active'
                                    ) ?>

                                </span>

                            </td>


                        </tr>


                    <?php endforeach; endif; ?>


                </tbody>


            </table>


            <div
                id="csTeamEmpty"
                class="cs-team-empty"
            >

                <div class="cs-team-empty-title">
                    No teams found
                </div>

                <div class="cs-team-empty-description">
                    Try changing your search or filters.
                </div>

            </div>


        </div>


    </section>


</div>


<!-- ============================================================
     CREATE TEAM MODAL
     ============================================================ -->

<div
    id="csCreateTeamOverlay"
    class="cs-create-team-overlay"
    aria-hidden="true"
>


    <div
        class="cs-create-team-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="csCreateTeamTitle"
    >


        <div class="cs-create-team-header">


            <div class="cs-create-team-heading">


                <h2
                    id="csCreateTeamTitle"
                    class="cs-create-team-title"
                >
                    Create Support Team
                </h2>


                <p class="cs-create-team-modal-description">
                    Create a team that can receive and manage customer tickets.
                </p>


            </div>


            <button
                type="button"
                class="cs-create-team-close"
                onclick="closeCustomerSupportTeamModal()"
                aria-label="Close"
            >
                ×
            </button>


        </div>


        <?php
        $csCreateTeamAction = site_url('customer-support/teams/create');
        $csCreateTeamParts = parse_url($csCreateTeamAction);
        if (is_array($csCreateTeamParts) && !empty($csCreateTeamParts['path'])) {
            $csCreateTeamAction = $csCreateTeamParts['path']
                . (isset($csCreateTeamParts['query']) && $csCreateTeamParts['query'] !== ''
                    ? ('?' . $csCreateTeamParts['query'])
                    : '');
        }
        ?>
        <form
            method="post"
            id="csCreateTeamForm"
            action="<?= esc($csCreateTeamAction, 'attr') ?>"
        >
            <?= csrf_field() ?>


            <div class="cs-create-team-body">


                <div class="cs-create-team-grid">


                    <!-- TEAM NAME -->

                    <div class="cs-create-team-field">


                        <label class="cs-create-team-label">
                            Team Name
                        </label>


                        <input
                            type="text"
                            name="name"
                            class="cs-create-team-input"
                            placeholder="e.g. Procurement Support"
                            maxlength="100"
                            required
                        >


                    </div>


                    <div class="cs-create-team-field">
                        <label class="cs-create-team-label">Team Level / Function</label>
                        <select name="team_level" id="csCreateTeamLevel" class="cs-create-team-select">
                            <?php foreach ($teamLevels as $level): ?>
                                <option value="<?= esc($level['value']) ?>" <?= ($level['value'] === 'general') ? 'selected' : '' ?>>
                                    <?= esc($level['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="cs-create-team-hint" style="margin-top:6px;font-size:12px;color:var(--cs-text-subtle);">
                            Level describes operational function. Application permissions still come from Roles &amp; Permissions.
                        </div>
                    </div>

                    <div class="cs-create-team-field">
                        <label class="cs-create-team-label">Branch Scope</label>
                        <select name="branch_scope" id="csCreateBranchScope" class="cs-create-team-select">
                            <?php if ($actorCompanyWide): ?>
                                <option value="company" selected>All Branches (Company-wide)</option>
                            <?php endif; ?>
                            <option value="selected" <?= $actorCompanyWide ? '' : 'selected' ?>>Specific Branch(es)</option>
                        </select>
                        <div id="csCreateBranchBox" class="cs-create-team-checkboxes" style="margin-top:8px;max-height:140px;overflow:auto;border:1px solid var(--cs-border);border-radius:6px;padding:8px;<?= $actorCompanyWide ? 'display:none;' : '' ?>">
                            <?php if (empty($branchOptions)): ?>
                                <div style="font-size:12px;color:var(--cs-text-subtle);">No authorized branches available.</div>
                            <?php else: ?>
                                <?php foreach ($branchOptions as $branch): ?>
                                    <?php
                                    $bid = isset($branch['id']) ? (int) $branch['id'] : (isset($branch['factor_branch_id']) ? (int) $branch['factor_branch_id'] : 0);
                                    $bname = isset($branch['name']) ? (string) $branch['name'] : (isset($branch['branch_name']) ? (string) $branch['branch_name'] : ('Branch #' . $bid));
                                    if ($bid <= 0) {
                                        continue;
                                    }
                                    ?>
                                    <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin:4px 0;">
                                        <input type="checkbox" name="branch_ids[]" value="<?= (int) $bid ?>">
                                        <span><?= esc($bname) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="cs-create-team-field full">
                        <label class="cs-create-team-label">Product Coverage</label>
                        <select name="product_coverage" id="csCreateProductCoverage" class="cs-create-team-select">
                            <option value="single" selected>Single Product</option>
                            <option value="selected">Selected Products</option>
                            <option value="all">All Eligible Products</option>
                        </select>
                        <div id="csCreateProductSingle" style="margin-top:8px;">
                            <select name="product_ids[]" id="csCreateTeamProduct" class="cs-create-team-select">
                                <?php if (empty($productOptions)): ?>
                                    <option value="">No eligible products</option>
                                <?php else: ?>
                                    <?php foreach ($productOptions as $product): ?>
                                        <option value="<?= (int) $product['id'] ?>"><?= esc($product['name']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div id="csCreateProductSelected" class="cs-create-team-checkboxes" style="display:none;margin-top:8px;max-height:160px;overflow:auto;border:1px solid var(--cs-border);border-radius:6px;padding:8px;">
                            <?php foreach ($productOptions as $product): ?>
                                <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin:4px 0;">
                                    <input type="checkbox" name="product_ids[]" value="<?= (int) $product['id'] ?>" disabled>
                                    <span><?= esc($product['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div id="csCreateProductAllHint" style="display:none;margin-top:8px;font-size:12px;color:var(--cs-text-subtle);">
                            This team automatically covers every eligible support-enabled product in this workspace.
                        </div>
                    </div>


                    <!-- DESCRIPTION -->

                    <div class="cs-create-team-field full">


                        <label class="cs-create-team-label">
                            Description
                        </label>


                        <textarea
                            name="description"
                            class="cs-create-team-textarea"
                            maxlength="500"
                            placeholder="Describe the responsibility of this support team..."
                        ></textarea>


                    </div>


                    <!-- TEAM LEAD -->

                    <div class="cs-create-team-field">


                        <label class="cs-create-team-label">
                            Team Lead
                        </label>


                        <select
                            name="lead"
                            class="cs-create-team-select"
                        >


                            <option value="">
                                Select team lead
                            </option>


                            <?php foreach ($people as $person): ?>

                                <?php

                                $personId = isset($person['person_id'])
                                    ? (int) $person['person_id']
                                    : 0;

                                $personName = isset($person['name'])
                                    ? trim((string) $person['name'])
                                    : '';

                                $personDesignation = isset($person['designation'])
                                    ? trim((string) $person['designation'])
                                    : '';

                                if ($personId <= 0 || $personName === '') {
                                    continue;
                                }

                                ?>

                                <option value="<?= esc($personId) ?>">
                                    <?= esc($personName) ?><?= $personDesignation !== ''
                                        ? ' — ' . esc($personDesignation)
                                        : ''
                                    ?>
                                </option>

                            <?php endforeach; ?>


                        </select>


                    </div>


                    <!-- STATUS -->

                    <div class="cs-create-team-field">


                        <label class="cs-create-team-label">
                            Status
                        </label>


                        <select
                            name="status"
                            class="cs-create-team-select"
                        >


                            <option value="Active" selected>
                                Active
                            </option>


                            <option value="Inactive">
                                Inactive
                            </option>


                        </select>


                    </div>


                    <!-- ASSIGNMENT -->

                    <div class="cs-create-team-field full">


                        <label class="cs-create-team-checkbox">


                            <input
                                type="checkbox"
                                name="assignment_enabled"
                                value="1"
                                checked
                            >


                            <span>
                                Allow this team to receive automatic ticket assignments
                            </span>


                        </label>


                    </div>


                </div>


            </div>


            <!-- MODAL FOOTER -->

            <div class="cs-create-team-footer">


                <button
                    type="button"
                    class="cs-create-team-btn"
                    onclick="closeCustomerSupportTeamModal()"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    class="cs-create-team-btn cs-create-team-btn-primary"
                >
                    Create Team
                </button>


            </div>


        </form>


    </div>


</div>


<script>


/* ============================================================
   FILTER TEAMS
   ============================================================ */

function filterCustomerSupportTeams()
{
    if (window.csTeamsAwaiting) {
        var pendingEmpty = document.getElementById('csTeamEmpty');
        if (pendingEmpty) {
            pendingEmpty.style.display = 'none';
        }
        return;
    }

    var searchElement =
        document.getElementById(
            'csTeamSearch'
        );


    var productElement =
        document.getElementById(
            'csTeamProduct'
        );


    var statusElement =
        document.getElementById(
            'csTeamStatus'
        );


    if (
        !searchElement ||
        !productElement ||
        !statusElement
    ) {
        return;
    }


    var search =
        searchElement.value
            .toLowerCase()
            .trim();


    var product =
        productElement.value;


    var status =
        statusElement.value;


    var rows =
        document.querySelectorAll(
            '.cs-team-row'
        );


    var visibleCount = 0;


    rows.forEach(function (row) {


        var name =
            (
                row.getAttribute(
                    'data-name'
                ) || ''
            )
            .toLowerCase();


        var id =
            (
                row.getAttribute(
                    'data-id'
                ) || ''
            )
            .toLowerCase();


        var rowProduct =
            row.getAttribute(
                'data-product'
            ) || '';


        var rowStatus =
            row.getAttribute(
                'data-status'
            ) || '';


        var matchesSearch =
            !search ||
            name.indexOf(search) !== -1 ||
            id.indexOf(search) !== -1;


        var matchesProduct =
            !product ||
            rowProduct === product;


        var matchesStatus =
            !status ||
            rowStatus === status;


        var visible =
            matchesSearch &&
            matchesProduct &&
            matchesStatus;


        row.style.display =
            visible
                ? ''
                : 'none';


        if (visible) {
            visibleCount++;
        }


    });


    var emptyElement =
        document.getElementById(
            'csTeamEmpty'
        );


    if (emptyElement) {

        emptyElement.style.display =
            visibleCount === 0
                ? 'block'
                : 'none';

    }

}


/* ============================================================
   RESET FILTERS
   ============================================================ */

function resetCustomerSupportTeamFilters()
{

    var searchElement =
        document.getElementById(
            'csTeamSearch'
        );


    var productElement =
        document.getElementById(
            'csTeamProduct'
        );


    var statusElement =
        document.getElementById(
            'csTeamStatus'
        );


    if (searchElement) {
        searchElement.value = '';
    }


    if (productElement) {
        productElement.value = '';
    }


    if (statusElement) {
        statusElement.value = '';
    }


    filterCustomerSupportTeams();

}


/* ============================================================
   OPEN TEAM
   ============================================================ */

function openCustomerSupportTeam(teamId)
{

    if (!teamId) {
        return;
    }

    var base = '<?= site_url('customer-support/teams') ?>';
    try {
        if (base && base.indexOf('://') !== -1) {
            var parsed = document.createElement('a');
            parsed.href = base;
            var path = parsed.pathname || '';
            var here = window.location.pathname || '';
            if (here.indexOf('/index.php/') !== -1 && path.indexOf('/index.php/') === -1 && path.indexOf('/customer-support/') === 0) {
                path = '/index.php' + path;
            }
            base = path || base;
        }
    } catch (err) {}

    window.location.href = String(base).replace(/\/$/, '') + '/' + encodeURIComponent(teamId);

}


/* ============================================================
   CREATE TEAM
   ============================================================ */

function createCustomerSupportTeam()
{

    openCustomerSupportTeamModal();

}


/* ============================================================
   OPEN CREATE TEAM MODAL
   ============================================================ */

function openCustomerSupportTeamModal()
{

    var modal =
        document.getElementById(
            'csCreateTeamOverlay'
        );


    if (!modal) {

        console.error(
            'Customer Support Create Team modal was not found.'
        );

        return;

    }


    modal.classList.add(
        'is-open'
    );


    modal.setAttribute(
        'aria-hidden',
        'false'
    );


    var nameInput =
        modal.querySelector(
            'input[name="name"]'
        );


    if (nameInput) {

        setTimeout(
            function () {

                nameInput.focus();

            },
            50
        );

    }

}


/* ============================================================
   CLOSE CREATE TEAM MODAL
   ============================================================ */

function closeCustomerSupportTeamModal()
{

    var modal =
        document.getElementById(
            'csCreateTeamOverlay'
        );


    if (!modal) {
        return;
    }


    modal.classList.remove(
        'is-open'
    );


    modal.setAttribute(
        'aria-hidden',
        'true'
    );

}


/* ============================================================
   ESCAPE KEY
   ============================================================ */

document.addEventListener(
    'keydown',
    function (event) {

        if (
            event.key === 'Escape' ||
            event.key === 'Esc'
        ) {

            closeCustomerSupportTeamModal();

        }

    }
);


/* ============================================================
   CLICK OUTSIDE MODAL
   ============================================================ */

document.addEventListener(
    'click',
    function (event) {

        var overlay =
            document.getElementById(
                'csCreateTeamOverlay'
            );


        if (
            overlay &&
            event.target === overlay
        ) {

            closeCustomerSupportTeamModal();

        }

    }
);


/* ============================================================
   INITIALIZE
   ============================================================ */

document.addEventListener(
    'DOMContentLoaded',
    function () {

        filterCustomerSupportTeams();

    }
);

<?php if ($csTeamJson !== ''): ?>
window.csTeamsAwaiting = true;
(function () {
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function fail() {
        window.csTeamsAwaiting = false;
        ['csTeamTotal', 'csTeamAgents', 'csTeamOpen', 'csTeamPending'].forEach(function (id) {
            var node = document.getElementById(id);
            if (node) node.textContent = '—';
        });
        var body = document.getElementById('csTeamTableBody');
        if (body) body.innerHTML = '';
    }
    function sameOriginUrl(url) {
        if (!url) return '';
        try {
            var value = String(url);
            if (value.charAt(0) === '/' || value.indexOf('://') === -1) return value;
            var parsed = document.createElement('a');
            parsed.href = value;
            var path = parsed.pathname || '';
            var search = parsed.search || '';
            var here = window.location.pathname || '';
            if (here.indexOf('/index.php/') !== -1 && path.indexOf('/index.php/') === -1 && path.indexOf('/customer-support/') === 0) {
                path = '/index.php' + path;
            }
            return path + search;
        } catch (err) {
            return String(url || '');
        }
    }
    function asArray(value) {
        if (Array.isArray(value)) return value;
        if (value && Array.isArray(value.branches)) return value.branches;
        return [];
    }
    fetch(sameOriginUrl(<?= json_encode($csTeamJson) ?>), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (response) {
            if (!response.ok) throw new Error('Teams request failed');
            return response.json();
        })
        .then(function (payload) {
            if (!payload || payload.success !== true || !payload.data) {
                fail();
                return;
            }
            var teams = payload.data.teams || [];
            var filters = payload.data.teamFilters || {};
            var products = filters.products || [];
            var statuses = filters.statuses || [];
            var productSelect = document.getElementById('csTeamProduct');
            if (productSelect) {
                productSelect.innerHTML = '<option value="">All Products</option>' + products.map(function (product) {
                    return '<option value="' + text(product) + '">' + text(product) + '</option>';
                }).join('');
            }
            var statusSelect = document.getElementById('csTeamStatus');
            if (statusSelect) {
                statusSelect.innerHTML = '<option value="">All Status</option>' + statuses.map(function (status) {
                    return '<option value="' + text(status) + '">' + text(status) + '</option>';
                }).join('');
            }
            var productOptions = asArray(filters.product_options);
            var createProduct = document.getElementById('csCreateTeamProduct');
            if (createProduct && productOptions.length) {
                createProduct.innerHTML = productOptions.map(function (product) {
                    return '<option value="' + text(product.id) + '">' + text(product.name) + '</option>';
                }).join('');
            }
            var selectedBox = document.getElementById('csCreateProductSelected');
            if (selectedBox && productOptions.length) {
                selectedBox.innerHTML = productOptions.map(function (product) {
                    return '<label style="display:flex;gap:8px;align-items:center;font-size:13px;margin:4px 0;"><input type="checkbox" name="product_ids[]" value="' + text(product.id) + '" disabled><span>' + text(product.name) + '</span></label>';
                }).join('');
            }
            var branchBox = document.getElementById('csCreateBranchBox');
            var branchOptions = asArray(filters.branch_options);
            if (branchBox) {
                branchBox.innerHTML = branchOptions.length
                    ? branchOptions.map(function (branch) {
                        var id = branch.id || branch.factor_branch_id;
                        var label = branch.name || branch.branch_name || ('Branch #' + id);
                        return '<label style="display:flex;gap:8px;align-items:center;font-size:13px;margin:4px 0;"><input type="checkbox" name="branch_ids[]" value="' + text(id) + '" disabled><span>' + text(label) + '</span></label>';
                    }).join('')
                    : '<div style="font-size:12px;color:var(--cs-text-subtle);">No authorized branches available.</div>';
            }
            var branchScopeSelect = document.getElementById('csCreateBranchScope');
            if (branchScopeSelect) {
                var companyWide = !!filters.actor_company_wide;
                var previousScope = branchScopeSelect.value;
                var scopeHtml = '';
                if (companyWide) {
                    scopeHtml += '<option value="company">All Branches (Company-wide)</option>';
                }
                scopeHtml += '<option value="selected">Specific Branch(es)</option>';
                branchScopeSelect.innerHTML = scopeHtml;
                if (companyWide && (previousScope === 'company' || previousScope === '' || previousScope === 'selected' && !branchOptions.length)) {
                    branchScopeSelect.value = 'company';
                } else if (previousScope === 'selected' || !companyWide) {
                    branchScopeSelect.value = 'selected';
                } else {
                    branchScopeSelect.value = companyWide ? 'company' : 'selected';
                }
                if (typeof syncBranches === 'function') {
                    syncBranches();
                } else {
                    var selectedBranches = branchScopeSelect.value === 'selected';
                    if (branchBox) {
                        branchBox.style.display = selectedBranches ? '' : 'none';
                        branchBox.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
                            input.disabled = !selectedBranches;
                            if (!selectedBranches) input.checked = false;
                        });
                    }
                }
            }
            var agents = 0;
            var open = 0;
            var pending = 0;
            var body = document.getElementById('csTeamTableBody');
            body.innerHTML = teams.map(function (team) {
                agents += parseInt(team.members_count, 10) || 0;
                open += parseInt(team.open_tickets, 10) || 0;
                pending += parseInt(team.pending_tickets, 10) || 0;
                var inactive = String(team.status || '').toLowerCase() === 'inactive' ? ' inactive' : '';
                var level = text(team.team_level_label || team.team_level || 'General');
                var productsLabel = text(team.product || 'General');
                var branchLabel = text(team.branches_label || (team.branch_scope === 'selected' ? 'Selected branches' : 'All Branches'));
                return '<tr class="cs-team-row" data-name="' + text(team.name || '') + '" data-id="' + text(team.id || '') + '" data-product="' + productsLabel + '" data-status="' + text(team.status || '') + '" onclick="openCustomerSupportTeam(\'' + text(team.id || '') + '\')">'
                    + '<td><div class="cs-team-name">' + text(team.name || '') + '</div><div class="cs-team-id">' + text(team.description || '') + '</div></td>'
                    + '<td><span class="cs-team-product">' + level + '</span></td>'
                    + '<td><span class="cs-team-product">' + productsLabel + '</span></td>'
                    + '<td><span class="cs-team-product">' + branchLabel + '</span></td>'
                    + '<td><span class="cs-team-number">' + text(team.members_count == null ? '0' : team.members_count) + '</span></td>'
                    + '<td><span class="cs-team-status' + inactive + '">' + text(team.status || 'Active') + '</span></td></tr>';
            }).join('');
            document.getElementById('csTeamTotal').textContent = String(teams.length);
            document.getElementById('csTeamAgents').textContent = String(agents);
            document.getElementById('csTeamOpen').textContent = String(open);
            document.getElementById('csTeamPending').textContent = String(pending);
            window.csTeamsAwaiting = false;
            if (typeof filterCustomerSupportTeams === 'function') filterCustomerSupportTeams();
        })
        .catch(fail);
})();

(function () {
    function syncCoverage() {
        var mode = document.getElementById('csCreateProductCoverage');
        var single = document.getElementById('csCreateProductSingle');
        var selected = document.getElementById('csCreateProductSelected');
        var allHint = document.getElementById('csCreateProductAllHint');
        if (!mode) return;
        var value = mode.value;
        if (single) single.style.display = value === 'single' ? '' : 'none';
        if (selected) selected.style.display = value === 'selected' ? '' : 'none';
        if (allHint) allHint.style.display = value === 'all' ? '' : 'none';
        var singleSelect = document.getElementById('csCreateTeamProduct');
        if (singleSelect) singleSelect.disabled = value !== 'single';
        if (selected) {
            selected.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
                input.disabled = value !== 'selected';
                if (value !== 'selected') input.checked = false;
            });
        }
    }
    function syncBranches() {
        var scope = document.getElementById('csCreateBranchScope');
        var box = document.getElementById('csCreateBranchBox');
        if (!scope || !box) return;
        var selected = scope.value === 'selected';
        box.style.display = selected ? '' : 'none';
        box.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
            input.disabled = !selected;
            if (!selected) input.checked = false;
        });
    }
    var coverage = document.getElementById('csCreateProductCoverage');
    var branchScope = document.getElementById('csCreateBranchScope');
    if (coverage) coverage.addEventListener('change', syncCoverage);
    if (branchScope) branchScope.addEventListener('change', syncBranches);
    syncCoverage();
    syncBranches();
    var createForm = document.getElementById('csCreateTeamForm');
    if (createForm) {
        createForm.addEventListener('submit', function () {
            syncCoverage();
            syncBranches();
        });
    }
})();
<?php endif; ?>


</script>

