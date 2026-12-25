<?php

$csTdJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$team = isset($team)
    ? $team
    : array();

if (empty($team) && $csTdJson === '') {
    echo '<div style="padding:30px;font-family:Arial,sans-serif;">Team not found.</div>';
    return;
}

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

$canTeamManage =
    $canUiPermission('team.manage');

$canTeamMemberManage =
    $canUiPermission('team.member_manage');

$teamId =
    isset($team['id'])
        ? $team['id']
        : '';

$teamName =
    isset($team['name'])
        ? $team['name']
        : '';

$description =
    isset($team['description'])
        ? $team['description']
        : '';

$productCoverage =
    isset($team['product_coverage']) && $team['product_coverage'] !== ''
        ? (string) $team['product_coverage']
        : '';

$product =
    isset($team['product']) && $team['product'] !== ''
        ? $team['product']
        : (
            $productCoverage === 'all'
                ? 'All Products'
                : (
                    $productCoverage === 'legacy'
                        ? 'General'
                        : ($csTdJson !== '' ? '' : 'Unavailable')
                )
        );

$teamLevel =
    isset($team['team_level_label']) && $team['team_level_label'] !== ''
        ? (string) $team['team_level_label']
        : (
            isset($team['team_level']) && $team['team_level'] !== ''
                ? (string) $team['team_level']
                : ($csTdJson !== '' ? '' : 'General')
        );

$agents =
    isset($team['members_count'])
        ? (int) $team['members_count']
        : 0;

$open =
    isset($team['open_tickets'])
        ? (int) $team['open_tickets']
        : 0;

$pending =
    isset($team['pending_tickets'])
        ? (int) $team['pending_tickets']
        : 0;

$resolved =
    isset($team['resolved_tickets'])
        ? (int) $team['resolved_tickets']
        : 0;

$status =
    isset($team['status']) && $team['status'] !== ''
        ? $team['status']
        : ($csTdJson !== '' ? '' : 'Active');

$escalationEnabled =
    !empty($team['escalation_enabled']);

$escalateToTeamId =
    isset($team['escalate_to_team_id']) && (int) $team['escalate_to_team_id'] > 0
        ? (int) $team['escalate_to_team_id']
        : 0;

$escalateToTeamName =
    isset($team['escalate_to_team_name'])
        ? (string) $team['escalate_to_team_name']
        : '';

$escalationMethod =
    isset($team['escalation_method']) && $team['escalation_method'] !== ''
        ? (string) $team['escalation_method']
        : 'both';

$escalationMethodLabel =
    isset($team['escalation_method_label']) && $team['escalation_method_label'] !== ''
        ? (string) $team['escalation_method_label']
        : (
            $escalationMethod === 'manual'
                ? 'Manual Only'
                : ($escalationMethod === 'automatic' ? 'Automatic Only' : 'Both')
        );

$escalationTeamOptions =
    isset($team['escalation_team_options']) && is_array($team['escalation_team_options'])
        ? $team['escalation_team_options']
        : array();

$lead =
    isset($team['lead'])
        ? $team['lead']
        : '';

$leadPersonId =
    isset($team['team_lead_person_id'])
        ? (int) $team['team_lead_person_id']
        : 0;

$assignmentEnabled =
    isset($team['assignment_enabled'])
        ? (bool) $team['assignment_enabled']
        : true;

$members =
    isset($team['members'])
    && is_array($team['members'])
        ? $team['members']
        : array();

$leadOptions =
    isset($team['lead_options'])
    && is_array($team['lead_options'])
        ? $team['lead_options']
        : array();

$productOptions =
    isset($team['product_options'])
    && is_array($team['product_options'])
        ? $team['product_options']
        : array();


$memberInitials =
    function ($name) {
        $name = trim((string) $name);

        if ($name === '') {
            return '--';
        }

        $parts = preg_split('/\s+/', $name);
        $initials = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            $initials .= strtoupper(substr($part, 0, 1));

            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== ''
            ? $initials
            : '--';
    };

?>


<style>


.cs-team-detail {
    width: 100%;
}


.cs-team-detail-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 20px;
}


.cs-team-detail-left {
    min-width: 0;
}


.cs-team-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 12px;
    color: var(--cs-text-muted);
    font-size: 12.5px;
    font-weight: 600;
    text-decoration: none;
}


.cs-team-back:hover {
    color: var(--cs-brand);
}


.cs-team-detail-title {
    margin: 0;
    color: var(--cs-text);
    font-size: 28px;
    line-height: 1.2;
    font-weight: 700;
}


.cs-team-detail-id {
    margin-top: 5px;
    color: #94a3b8;
    font-size: 12px;
    font-weight: 600;
}


.cs-team-detail-description {
    max-width: 700px;
    margin: 8px 0 0;
    color: var(--cs-text-muted);
    font-size: 13.5px;
    line-height: 1.55;
}


.cs-team-detail-actions {
    display: flex;
    gap: 8px;
}


.cs-team-detail-btn {
    height: 36px;
    padding: 0 13px;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #475569;
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
}


.cs-team-detail-btn:hover {
    background: #f8fafc;
}


.cs-team-detail-btn-primary {
    border-color: var(--cs-brand);
    background: var(--cs-brand);
    color: #ffffff;
}


.cs-team-detail-btn-primary:hover {
    background: var(--cs-brand-strong);
}


.cs-team-detail-btn-danger {
    border-color: #fecaca;
    background: #fef2f2;
    color: #b91c1c;
}


.cs-team-detail-btn-danger:hover {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #991b1b;
}


.cs-team-status {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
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


.cs-team-product {
    display: inline-flex;
    align-items: center;
    padding: 5px 9px;
    border-radius: 999px;
    background: var(--cs-brand-soft);
    color: var(--cs-brand);
    font-size: 11px;
    font-weight: 700;
}


.cs-team-detail-summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 16px;
}


.cs-team-detail-stat {
    padding: 15px;
    border: 1px solid #e4e9f2;
    border-radius: 12px;
    background: var(--cs-surface);
}


.cs-team-detail-stat-label {
    color: #94a3b8;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
}


.cs-team-detail-stat-value {
    margin-top: 7px;
    color: var(--cs-text);
    font-size: 23px;
    font-weight: 700;
}


.cs-team-detail-grid {
    display: grid;
    grid-template-columns:
        minmax(0, 1.7fr)
        minmax(280px, .8fr);
    gap: 14px;
}


.cs-team-detail-card {
    border: 1px solid #e4e9f2;
    border-radius: 14px;
    background: var(--cs-surface);
}


.cs-team-detail-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 48px;
    padding: 0 15px;
    border-bottom: 1px solid #eef1f7;
}


.cs-team-detail-card-title {
    margin: 0;
    color: #1e293b;
    font-size: 13.5px;
    font-weight: 700;
}


.cs-team-detail-card-subtitle {
    color: #94a3b8;
    font-size: 11px;
}


.cs-team-detail-card-body {
    padding: 15px;
}


.cs-team-member-placeholder {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
}


.cs-team-member-placeholder:last-child {
    border-bottom: 0;
}


.cs-team-member-main {
    display: flex;
    align-items: center;
    gap: 10px;
}


.cs-team-member-avatar {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #f1f5f9;
    color: var(--cs-text-muted);
    font-size: 12px;
    font-weight: 700;
}


.cs-team-member-name {
    color: #334155;
    font-size: 12.5px;
    font-weight: 700;
}


.cs-team-member-role {
    margin-top: 2px;
    color: #94a3b8;
    font-size: 11px;
}


.cs-team-member-state {
    color: var(--cs-text-muted);
    font-size: 11px;
    font-weight: 600;
}


.cs-team-info-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 11px 0;
    border-bottom: 1px solid #f1f5f9;
}


.cs-team-info-row:last-child {
    border-bottom: 0;
}


.cs-team-info-label {
    color: #94a3b8;
    font-size: 12px;
}


.cs-team-info-value {
    color: #334155;
    font-size: 12px;
    font-weight: 700;
    text-align: right;
}


.cs-team-note {
    padding: 12px;
    border: 1px solid #dfe5ee;
    border-radius: 10px;
    background: #f8fafc;
    color: var(--cs-text-muted);
    font-size: 12px;
    line-height: 1.5;
}


/* ============================================================
   FLASH MESSAGE
   ============================================================ */

.cs-team-alert {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 15px;
    padding: 11px 13px;
    border-radius: 12px;
    font-size: 12.5px;
    font-weight: 600;
}


.cs-team-alert-success {
    border: 1px solid #bbf7d0;
    background: #f0fdf4;
    color: #166534;
}


.cs-team-alert-error {
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #991b1b;
}


/* ============================================================
   EDIT TEAM MODAL
   ============================================================ */

.cs-edit-team-overlay {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .48);
    backdrop-filter: blur(4px);
}


.cs-edit-team-overlay.is-open,
.cs-remove-team-overlay.is-open {
    display: flex;
}


.cs-remove-team-overlay {
    position: fixed;
    inset: 0;
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .48);
    backdrop-filter: blur(4px);
}


.cs-remove-team-modal {
    width: min(480px, 100%);
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 18px;
    background: var(--cs-surface);
    box-shadow:
        0 30px 80px rgba(15, 23, 42, .25);
}


.cs-remove-team-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #fee2e2;
    background: #fef2f2;
}


.cs-remove-team-title {
    margin: 0;
    color: #991b1b;
    font-size: 18px;
    font-weight: 700;
}


.cs-remove-team-subtitle {
    margin: 5px 0 0;
    color: #b91c1c;
    font-size: 12.5px;
}


.cs-remove-team-close {
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #b91c1c;
    font-size: 19px;
    cursor: pointer;
}


.cs-remove-team-close:hover {
    background: #fee2e2;
    color: #7f1d1d;
}


.cs-remove-team-body {
    padding: 20px 22px;
}


.cs-remove-team-lead {
    margin: 0 0 8px;
    color: var(--cs-text-muted);
    font-size: 13px;
}


.cs-remove-team-name {
    margin: 0 0 14px;
    padding: 12px 14px;
    border: 1px solid #fecaca;
    border-radius: 12px;
    background: #fff7f7;
    color: #7f1d1d;
    font-size: 16px;
    font-weight: 700;
}


.cs-remove-team-copy {
    margin: 0 0 12px;
    color: #475569;
    font-size: 13px;
    line-height: 1.55;
}


.cs-remove-team-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px solid #eef1f7;
}


.cs-remove-team-btn {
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


.cs-remove-team-btn-danger {
    border-color: #dc2626;
    background: #dc2626;
    color: #ffffff;
}


.cs-remove-team-btn-danger:hover {
    border-color: #b91c1c;
    background: #b91c1c;
}


.cs-edit-team-modal {
    width: min(600px, 100%);
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 18px;
    background: var(--cs-surface);
    box-shadow:
        0 30px 80px rgba(15, 23, 42, .25);
}


.cs-edit-team-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #eef1f7;
}


.cs-edit-team-title {
    margin: 0;
    color: var(--cs-text);
    font-size: 18px;
    font-weight: 700;
}


.cs-edit-team-subtitle {
    margin: 5px 0 0;
    color: var(--cs-text-muted);
    font-size: 12.5px;
}


.cs-edit-team-close {
    width: 30px;
    height: 30px;
    border: 0;
    border-radius: 10px;
    background: #f8fafc;
    color: var(--cs-text-muted);
    font-size: 19px;
    cursor: pointer;
}


.cs-edit-team-close:hover {
    background: #f1f5f9;
    color: var(--cs-text);
}


.cs-edit-team-body {
    padding: 20px 22px;
}


.cs-edit-team-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}


.cs-edit-team-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
}


.cs-edit-team-field.full {
    grid-column: 1 / -1;
}


.cs-edit-team-label {
    color: #334155;
    font-size: 12.5px;
    font-weight: 700;
}


.cs-edit-team-input,
.cs-edit-team-select,
.cs-edit-team-textarea {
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


.cs-edit-team-input,
.cs-edit-team-select {
    height: 38px;
    padding: 0 11px;
}


.cs-edit-team-textarea {
    min-height: 90px;
    padding: 10px 11px;
    resize: vertical;
}


.cs-edit-team-input:focus,
.cs-edit-team-select:focus,
.cs-edit-team-textarea:focus {
    border-color: var(--cs-brand);
    box-shadow:
        0 0 0 3px var(--cs-brand-ring);
}


.cs-edit-team-checkbox {
    display: flex;
    align-items: center;
    gap: 9px;
    min-height: 38px;
    padding: 0 11px;
    border: 1px solid #dfe5ee;
    border-radius: 12px;
    background: #f8fafc;
}


.cs-edit-team-checkbox input {
    width: 15px;
    height: 15px;
    margin: 0;
}


.cs-edit-team-checkbox span {
    color: #475569;
    font-size: 12.5px;
    font-weight: 600;
}


.cs-edit-team-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 16px 22px;
    border-top: 1px solid #eef1f7;
    background: #fafafa;
}


.cs-edit-team-btn {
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


.cs-edit-team-btn-primary {
    border-color: var(--cs-brand);
    background: var(--cs-brand);
    color: #ffffff;
}


.cs-edit-team-btn-primary:hover {
    border-color: var(--cs-brand-strong);
    background: var(--cs-brand-strong);
}


@media (max-width: 900px) {

    .cs-team-detail-summary {
        grid-template-columns: repeat(2, 1fr);
    }

    .cs-team-detail-grid {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 650px) {

    .cs-team-detail-header {
        flex-direction: column;
    }

    .cs-team-detail-actions {
        width: 100%;
    }

    .cs-team-detail-btn {
        flex: 1;
    }

    .cs-team-detail-summary {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 600px) {

    .cs-edit-team-grid {
        grid-template-columns: 1fr;
    }

    .cs-edit-team-field.full {
        grid-column: auto;
    }

    .cs-edit-team-modal {
        max-height: 95vh;
        border-radius: 14px;
    }

}

</style>


<div class="cs-team-detail">


    <?php if (session()->getFlashdata('customer_support_success')): ?>

        <div class="cs-team-alert cs-team-alert-success">

            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.6"/><path d="m8.2 12.4 2.6 2.6 5-5.5"/></svg>

            <?= esc(
                session()->getFlashdata(
                    'customer_support_success'
                )
            ) ?>

        </div>

    <?php endif; ?>


    <?php if (session()->getFlashdata('customer_support_error')): ?>

        <div class="cs-team-alert cs-team-alert-error">

            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.6"/><path d="M12 8.2v4.6M12 15.9h.01"/></svg>

            <?= esc(
                session()->getFlashdata(
                    'customer_support_error'
                )
            ) ?>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="cs-team-detail-header">


        <div class="cs-team-detail-left">


            <a
                href="<?= site_url(
                    'customer-support/teams'
                ) ?>"
                class="cs-team-back"
            >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg>
                Back to Teams
            </a>


            <h1 class="cs-team-detail-title" id="csTdName">

                <?= $csTdJson !== '' ? '…' : esc($teamName) ?>

            </h1>


            <div class="cs-team-detail-id" id="csTdId">

                <?= $csTdJson !== '' ? '…' : esc($teamId) ?>

            </div>


            <p class="cs-team-detail-description" id="csTdDescription">

                <?= $csTdJson !== '' ? '…' : esc($description) ?>

            </p>


        </div>


        <div class="cs-team-detail-actions">


            <?php if ($canTeamManage): ?>

                <button
                    type="button"
                    class="cs-team-detail-btn"
                    onclick="openCustomerSupportEditTeamModal()"
                >
                    Edit Team
                </button>

                <button
                    type="button"
                    class="cs-team-detail-btn cs-team-detail-btn-danger"
                    onclick="openCustomerSupportRemoveTeamModal()"
                >
                    Remove Team
                </button>

            <?php endif; ?>


            <button
                type="button"
                class="cs-team-detail-btn cs-team-detail-btn-primary"
                onclick="manageCustomerSupportMembers()"
            >
                <?= $canTeamMemberManage
                    ? 'Manage Members'
                    : 'View Members'
                ?>
            </button>


        </div>


    </div>


    <div
        style="
            display:flex;
            align-items:center;
            gap:8px;
            margin-bottom:16px;
        "
    >

        <span class="cs-team-product" id="csTdLevel"><?= $csTdJson !== '' ? '…' : esc(isset($team['team_level_label']) ? $team['team_level_label'] : 'General') ?></span>
        <span class="cs-team-product" id="csTdProduct"><?= $csTdJson !== '' ? '…' : esc($product) ?></span>
        <span class="cs-team-product" id="csTdBranches"><?= $csTdJson !== '' ? '…' : esc(isset($team['branches_label']) ? $team['branches_label'] : 'All Branches') ?></span>
        <span
            class="cs-team-status<?= (
                $csTdJson === '' && strtolower($status) === 'inactive'
            )
                ? ' inactive'
                : ''
            ?>"
            id="csTdStatus"
        >
            <?= $csTdJson !== '' ? '…' : esc($status) ?>
        </span>
    </div>


    <!-- =====================================================
         SUMMARY
         ===================================================== -->

    <div class="cs-team-detail-summary">


        <div class="cs-team-detail-stat">

            <div class="cs-team-detail-stat-label">
                Agents
            </div>

            <div class="cs-team-detail-stat-value" id="csTdAgents">
                <?= $csTdJson !== '' ? '…' : $agents ?>
            </div>

        </div>


        <div class="cs-team-detail-stat">

            <div class="cs-team-detail-stat-label">
                Open Tickets
            </div>

            <div class="cs-team-detail-stat-value" id="csTdOpen">
                <?= $csTdJson !== '' ? '…' : $open ?>
            </div>

        </div>


        <div class="cs-team-detail-stat">

            <div class="cs-team-detail-stat-label">
                Pending
            </div>

            <div class="cs-team-detail-stat-value" id="csTdPending">
                <?= $csTdJson !== '' ? '…' : $pending ?>
            </div>

        </div>


        <div class="cs-team-detail-stat">

            <div class="cs-team-detail-stat-label">
                Resolved
            </div>

            <div class="cs-team-detail-stat-value" id="csTdResolved">
                <?= $csTdJson !== '' ? '…' : $resolved ?>
            </div>

        </div>


    </div>


    <!-- =====================================================
         CONTENT
         ===================================================== -->

    <div class="cs-team-detail-grid">


        <section class="cs-team-detail-card">


            <div class="cs-team-detail-card-header">

                <h2 class="cs-team-detail-card-title">
                    Team Members
                </h2>


                <span class="cs-team-detail-card-subtitle">

                    <span id="csTdAgentNote"><?= $csTdJson !== '' ? '…' : ($agents . ' agents') ?></span>

                </span>

            </div>


            <div class="cs-team-detail-card-body">


                <div id="csTdMembers">
                <?php if ($csTdJson !== ''): ?>
                    <div class="cs-team-note">Loading team…</div>
                <?php elseif (empty($members)): ?>

                    <div class="cs-team-note">
                        No active E-Factor employees are currently members of this team.
                        Use the Members page to add an employee from the central support workspace.
                    </div>

                <?php else: ?>

                    <?php foreach ($members as $member): ?>

                        <?php

                        $memberName = isset($member['name'])
                            ? (string) $member['name']
                            : 'Unknown';

                        $memberRole = isset($member['role'])
                            ? (string) $member['role']
                            : 'Support Agent';

                        $memberStatus = isset($member['presence_status'])
                            && $member['presence_status'] !== ''
                                ? (string) $member['presence_status']
                                : (isset($member['status'])
                                    ? (string) $member['status']
                                    : 'Offline');

                        $memberOpen = isset($member['open_tickets'])
                            ? (int) $member['open_tickets']
                            : 0;

                        $memberMax = isset($member['max_active_tickets'])
                            ? (int) $member['max_active_tickets']
                            : 10;

                        $memberCapacity = $memberMax === 0
                            ? $memberOpen . ' open · unlimited'
                            : $memberOpen . ' / ' . $memberMax . ' open';

                        $memberDesignation = isset($member['designation'])
                            ? trim((string) $member['designation'])
                            : '';

                        $memberDepartment = isset($member['department'])
                            ? trim((string) $member['department'])
                            : '';

                        $memberMeta = $memberRole;

                        if ($memberDesignation !== '') {
                            $memberMeta .= ' · ' . $memberDesignation;
                        } elseif ($memberDepartment !== '') {
                            $memberMeta .= ' · ' . $memberDepartment;
                        }

                        ?>

                        <div class="cs-team-member-placeholder">

                            <div class="cs-team-member-main">

                                <div class="cs-team-member-avatar">
                                    <?= esc(
                                        $memberInitials(
                                            $memberName
                                        )
                                    ) ?>
                                </div>

                                <div>

                                    <div class="cs-team-member-name">
                                        <?= esc($memberName) ?>
                                    </div>

                                    <div class="cs-team-member-role">
                                        <?= esc($memberMeta) ?>
                                    </div>

                                </div>

                            </div>

                            <div class="cs-team-member-state">
                                <?= esc($memberStatus) ?>
                                ·
                                <?= esc($memberCapacity) ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                    <div class="cs-team-note">
                        Showing live members from the central E-Factor support workspace.
                        Assignment eligibility, presence, capacity, skills and routing readiness are managed from the Members page.
                    </div>

                <?php endif; ?>
                </div>


            </div>


        </section>


        <!-- =================================================
             TEAM CONFIGURATION
             ================================================= -->

        <section class="cs-team-detail-card">


            <div class="cs-team-detail-card-header">

                <h2 class="cs-team-detail-card-title">
                    Team Configuration
                </h2>

            </div>


            <div class="cs-team-detail-card-body">


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Team ID
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigId">
                        <?= esc($teamId !== '' ? $teamId : ($csTdJson !== '' ? 'Loading…' : 'Unavailable')) ?>
                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Product
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigProduct">
                        <?= esc($product !== '' ? $product : ($csTdJson !== '' ? 'Loading…' : 'Unavailable')) ?>
                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Team Level
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigLevel">
                        <?= esc($teamLevel !== '' ? $teamLevel : ($csTdJson !== '' ? 'Loading…' : 'General')) ?>
                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Team Lead
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigLead">

                        <?= $lead !== ''
                            ? esc($lead)
                            : ($csTdJson !== '' ? 'Loading…' : 'Not assigned')
                        ?>

                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Status
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigStatus">
                        <?= esc($status !== '' ? $status : ($csTdJson !== '' ? 'Loading…' : 'Active')) ?>
                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Automatic Assignment
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigAssignment">

                        <?= $csTdJson !== '' && empty($team)
                            ? 'Loading…'
                            : ($assignmentEnabled ? 'Enabled' : 'Disabled')
                        ?>

                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Escalation
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigEscalation">
                        <?php if ($csTdJson !== '' && empty($team)): ?>
                            Loading…
                        <?php elseif ($escalationEnabled): ?>
                            Enabled → <?= esc($escalateToTeamName !== '' ? $escalateToTeamName : ('Team #' . $escalateToTeamId)) ?>
                            (<?= esc($escalationMethodLabel) ?>)
                        <?php else: ?>
                            Disabled
                        <?php endif; ?>
                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Open Tickets
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigOpen">
                        <?= $open ?>
                    </span>

                </div>


                <div class="cs-team-info-row">

                    <span class="cs-team-info-label">
                        Pending Tickets
                    </span>


                    <span class="cs-team-info-value" id="csTdConfigPending">
                        <?= $pending ?>
                    </span>

                </div>


            </div>


        </section>


    </div>


</div>


<?php if ($canTeamManage): ?>

<!-- ============================================================
     EDIT TEAM MODAL
     ============================================================ -->

<div
    id="csEditTeamOverlay"
    class="cs-edit-team-overlay"
    aria-hidden="true"
>


    <div
        class="cs-edit-team-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="csEditTeamTitle"
    >


        <div class="cs-edit-team-header">


            <div>

                <h2
                    id="csEditTeamTitle"
                    class="cs-edit-team-title"
                >
                    Edit Support Team
                </h2>


                <p class="cs-edit-team-subtitle">

                    Update team information and assignment configuration.

                </p>

            </div>


            <button
                type="button"
                class="cs-edit-team-close"
                onclick="closeCustomerSupportEditTeamModal()"
                aria-label="Close"
            >
                ×
            </button>


        </div>


        <form
            method="post"
            id="csEditTeamForm"
            action="<?= $csTdJson === '' ? site_url(
                'customer-support/teams/' .
                $teamId .
                '/update'
            ) : '' ?>"
        >
            <?= csrf_field() ?>


            <div class="cs-edit-team-body">


                <div class="cs-edit-team-grid">


                    <!-- TEAM NAME -->

                    <div class="cs-edit-team-field">

                        <label class="cs-edit-team-label">
                            Team Name
                        </label>


                        <input
                            type="text"
                            name="name"
                            id="csEditTeamName"
                            class="cs-edit-team-input"
                            value="<?= $csTdJson !== '' ? '' : esc($teamName) ?>"
                            maxlength="100"
                            required
                        >

                    </div>


                    <div class="cs-edit-team-field">
                        <label class="cs-edit-team-label">Team Level / Function</label>
                        <select name="team_level" id="csEditTeamLevel" class="cs-edit-team-select">
                            <option value="l1">L1 — First Level Support</option>
                            <option value="l2">L2 — Technical Support</option>
                            <option value="l3">L3 — Advanced Support</option>
                            <option value="development">Development</option>
                            <option value="general" selected>General / Other</option>
                        </select>
                    </div>

                    <div class="cs-edit-team-field">
                        <label class="cs-edit-team-label">Branch Scope</label>
                        <select name="branch_scope" id="csEditBranchScope" class="cs-edit-team-select">
                            <option value="company">All Branches (Company-wide)</option>
                            <option value="selected">Specific Branch(es)</option>
                        </select>
                        <div id="csEditBranchBox" style="display:none;margin-top:8px;max-height:120px;overflow:auto;border:1px solid var(--cs-border);border-radius:6px;padding:8px;"></div>
                    </div>

                    <div class="cs-edit-team-field full">
                        <label class="cs-edit-team-label">Product Coverage</label>
                        <select name="product_coverage" id="csEditProductCoverage" class="cs-edit-team-select">
                            <option value="legacy">General (historical)</option>
                            <option value="single">Single Product</option>
                            <option value="selected">Selected Products</option>
                            <option value="all">All Eligible Products</option>
                        </select>
                        <div id="csEditProductSingle" style="margin-top:8px;">
                            <select name="product_ids[]" id="csEditTeamProduct" class="cs-edit-team-select">
                                <?php if (empty($productOptions)): ?>
                                    <option value="">No eligible products</option>
                                <?php else: ?>
                                    <?php foreach ($productOptions as $editProduct): ?>
                                        <?php
                                        $optId = is_array($editProduct) ? (int) (isset($editProduct['id']) ? $editProduct['id'] : 0) : 0;
                                        $optName = is_array($editProduct) ? (string) (isset($editProduct['name']) ? $editProduct['name'] : '') : (string) $editProduct;
                                        if ($optId <= 0 && !is_array($editProduct)) {
                                            continue;
                                        }
                                        if ($optId <= 0) {
                                            continue;
                                        }
                                        ?>
                                        <option value="<?= $optId ?>"><?= esc($optName) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div id="csEditProductSelected" style="display:none;margin-top:8px;max-height:140px;overflow:auto;border:1px solid var(--cs-border);border-radius:6px;padding:8px;"></div>
                        <div id="csEditProductAllHint" style="display:none;margin-top:8px;font-size:12px;color:var(--cs-text-subtle);">
                            Covers every eligible support-enabled product in this workspace.
                        </div>
                    </div>


                    <!-- DESCRIPTION -->

                    <div class="cs-edit-team-field full">

                        <label class="cs-edit-team-label">
                            Description
                        </label>


                        <textarea
                            name="description"
                            id="csEditTeamDescription"
                            class="cs-edit-team-textarea"
                            maxlength="500"
                        ><?= $csTdJson !== '' ? '' : esc($description) ?></textarea>

                    </div>


                    <!-- TEAM LEAD -->

                    <div class="cs-edit-team-field">

                        <label class="cs-edit-team-label">
                            Team Lead
                        </label>


                        <select
                            name="lead"
                            id="csEditTeamLead"
                            class="cs-edit-team-select"
                        >

                            <option value="">
                                Select team lead
                            </option>


                            <?php foreach ($leadOptions as $editLead): ?>

                                <?php

                                $editLeadPersonId = isset($editLead['person_id'])
                                    ? (int) $editLead['person_id']
                                    : 0;

                                $editLeadName = isset($editLead['name'])
                                    ? trim((string) $editLead['name'])
                                    : '';

                                $editLeadDesignation = isset($editLead['designation'])
                                    ? trim((string) $editLead['designation'])
                                    : '';

                                if (
                                    $editLeadPersonId <= 0
                                    || $editLeadName === ''
                                ) {
                                    continue;
                                }

                                ?>

                                <option
                                    value="<?= esc($editLeadPersonId) ?>"
                                    <?= $leadPersonId === $editLeadPersonId
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    <?= esc($editLeadName) ?><?= $editLeadDesignation !== ''
                                        ? ' — ' . esc($editLeadDesignation)
                                        : ''
                                    ?>
                                </option>

                            <?php endforeach; ?>


                        </select>

                    </div>


                    <!-- STATUS -->

                    <div class="cs-edit-team-field">

                        <label class="cs-edit-team-label">
                            Status
                        </label>


                        <select
                            name="status"
                            id="csEditTeamStatus"
                            class="cs-edit-team-select"
                        >

                            <option
                                value="Active"
                                <?= (
                                    $status === 'Active'
                                )
                                    ? 'selected'
                                    : ''
                                ?>
                            >
                                Active
                            </option>


                            <option
                                value="Inactive"
                                <?= (
                                    $status === 'Inactive'
                                )
                                    ? 'selected'
                                    : ''
                                ?>
                            >
                                Inactive
                            </option>

                        </select>

                    </div>


                    <!-- AUTOMATIC ASSIGNMENT -->

                    <div class="cs-edit-team-field full">


                        <label class="cs-edit-team-checkbox">


                            <input
                                type="checkbox"
                                name="assignment_enabled"
                                id="csEditTeamAssignment"
                                value="1"
                                <?= ($csTdJson === '' && $assignmentEnabled)
                                    ? 'checked'
                                    : ''
                                ?>
                            >


                            <span>
                                Allow this team to receive automatic ticket assignments
                            </span>


                        </label>


                    </div>


                    <div class="cs-edit-team-field full" style="margin-top:8px;padding-top:12px;border-top:1px solid var(--cs-border);">
                        <label class="cs-edit-team-label">Escalation Settings</label>
                        <p style="margin:0 0 10px;font-size:12px;color:var(--cs-text-subtle);">
                            Configure one default destination team. Self-escalation and cross-brand destinations are blocked.
                        </p>
                        <label class="cs-edit-team-checkbox" style="margin-bottom:10px;">
                            <input
                                type="checkbox"
                                name="escalation_enabled"
                                id="csEditEscalationEnabled"
                                value="1"
                                <?= $escalationEnabled ? 'checked' : '' ?>
                            >
                            <span>Escalation Enabled</span>
                        </label>
                        <div class="cs-edit-team-field" style="margin-bottom:10px;">
                            <label class="cs-edit-team-label" for="csEditEscalateToTeam">Default Escalation Team</label>
                            <select
                                name="escalate_to_team_id"
                                id="csEditEscalateToTeam"
                                class="cs-edit-team-select"
                            >
                                <option value="">Select destination team</option>
                                <?php foreach ($escalationTeamOptions as $escOpt): ?>
                                    <?php
                                    $escOptId = isset($escOpt['id']) ? (int) $escOpt['id'] : 0;
                                    $escOptName = isset($escOpt['name']) ? (string) $escOpt['name'] : '';
                                    if ($escOptId <= 0 || $escOptName === '') {
                                        continue;
                                    }
                                    ?>
                                    <option
                                        value="<?= $escOptId ?>"
                                        <?= $escalateToTeamId === $escOptId ? 'selected' : '' ?>
                                    >
                                        <?= esc($escOptName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cs-edit-team-field">
                            <label class="cs-edit-team-label" for="csEditEscalationMethod">Escalation Method</label>
                            <select
                                name="escalation_method"
                                id="csEditEscalationMethod"
                                class="cs-edit-team-select"
                            >
                                <option value="manual" <?= $escalationMethod === 'manual' ? 'selected' : '' ?>>Manual Only</option>
                                <option value="automatic" <?= $escalationMethod === 'automatic' ? 'selected' : '' ?>>Automatic Only</option>
                                <option value="both" <?= ($escalationMethod === 'both' || $escalationMethod === '') ? 'selected' : '' ?>>Both</option>
                            </select>
                        </div>
                    </div>


                </div>


            </div>


            <div class="cs-edit-team-footer">


                <button
                    type="button"
                    class="cs-edit-team-btn"
                    onclick="closeCustomerSupportEditTeamModal()"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    class="cs-edit-team-btn cs-edit-team-btn-primary"
                >
                    Save Changes
                </button>


            </div>


        </form>


    </div>


</div>


<!-- ============================================================
     REMOVE TEAM MODAL
     ============================================================ -->

<div
    id="csRemoveTeamOverlay"
    class="cs-remove-team-overlay"
    aria-hidden="true"
>


    <div
        class="cs-remove-team-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="csRemoveTeamTitle"
    >


        <div class="cs-remove-team-header">


            <div>

                <h2
                    id="csRemoveTeamTitle"
                    class="cs-remove-team-title"
                >
                    Remove Team
                </h2>


                <p class="cs-remove-team-subtitle">
                    Confirm soft-removal of this support team
                </p>

            </div>


            <button
                type="button"
                class="cs-remove-team-close"
                onclick="closeCustomerSupportRemoveTeamModal()"
                aria-label="Close"
            >
                ×
            </button>


        </div>


        <form
            method="post"
            id="csRemoveTeamForm"
            action="<?= $csTdJson === '' ? site_url('customer-support/teams/' . rawurlencode((string) $teamId) . '/remove') : '' ?>"
            class="cs-remove-team-body"
        >


            <?= csrf_field() ?>


            <p class="cs-remove-team-lead">
                You are about to remove:
            </p>


            <div class="cs-remove-team-name">
                <?= esc($teamName) ?>
            </div>


            <p class="cs-remove-team-copy">
                This team will no longer be available for new ticket assignments.
                Historical tickets and assignment history will be preserved.
            </p>


            <p class="cs-remove-team-copy">
                Removal is blocked while this team still owns active tickets
                (New, Open, In Progress, or Pending Customer). Reassign or resolve
                those tickets first.
            </p>


            <div class="cs-remove-team-footer">


                <button
                    type="button"
                    class="cs-remove-team-btn"
                    onclick="closeCustomerSupportRemoveTeamModal()"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    class="cs-remove-team-btn cs-remove-team-btn-danger"
                >
                    Remove Team
                </button>


            </div>


        </form>


    </div>


</div>


<?php endif; ?>

<script>


/* ============================================================
   EDIT TEAM MODAL
   ============================================================ */

function openCustomerSupportEditTeamModal()
{

    var modal =
        document.getElementById(
            'csEditTeamOverlay'
        );


    if (!modal) {

        console.error(
            'Edit Team modal was not found.'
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


    var firstInput =
        modal.querySelector(
            'input[name="name"]'
        );


    if (firstInput) {

        setTimeout(
            function () {

                firstInput.focus();

                firstInput.select();

            },
            50
        );

    }

}


/* ============================================================
   CLOSE EDIT MODAL
   ============================================================ */

function closeCustomerSupportEditTeamModal()
{

    var modal =
        document.getElementById(
            'csEditTeamOverlay'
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
   MANAGE MEMBERS
   ============================================================ */

function manageCustomerSupportMembers()
{

    var memberTeamId = window.csTeamDetailId || <?= json_encode((string) $teamId) ?>;
    if (!memberTeamId) {
        return;
    }
    window.location.href =
        <?= json_encode(site_url('customer-support/teams')) ?> +
        '/' +
        encodeURIComponent(memberTeamId) +
        '/members';

}


/* ============================================================
   REMOVE TEAM MODAL
   ============================================================ */

function openCustomerSupportRemoveTeamModal()
{
    var modal = document.getElementById('csRemoveTeamOverlay');
    if (!modal) {
        return;
    }
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
}


function closeCustomerSupportRemoveTeamModal()
{
    var modal = document.getElementById('csRemoveTeamOverlay');
    if (!modal) {
        return;
    }
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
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

            closeCustomerSupportEditTeamModal();
            closeCustomerSupportRemoveTeamModal();

        }

    }
);


/* ============================================================
   CLICK OUTSIDE
   ============================================================ */

document.addEventListener(
    'click',
    function (event) {

        var editModal =
            document.getElementById(
                'csEditTeamOverlay'
            );


        if (
            editModal &&
            event.target === editModal
        ) {

            closeCustomerSupportEditTeamModal();

        }

        var removeModal =
            document.getElementById(
                'csRemoveTeamOverlay'
            );

        if (
            removeModal &&
            event.target === removeModal
        ) {

            closeCustomerSupportRemoveTeamModal();

        }

    }
);

<?php if ($csTdJson !== ''): ?>
window.csTeamDetailId = '';
window.__csTeamDetailLastError = null;
(function () {
    function sameOriginUrl(url) {
        if (!url) return '';
        try {
            var value = String(url);
            if (value.charAt(0) === '/' || value.indexOf('://') === -1) {
                return value;
            }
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
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function asArray(value) {
        if (Array.isArray(value)) {
            return value;
        }
        if (!value || typeof value !== 'object') {
            return [];
        }
        if (Array.isArray(value.branches)) {
            return value.branches;
        }
        if (Array.isArray(value.members)) {
            return value.members;
        }
        if (Array.isArray(value.items)) {
            return value.items;
        }
        var keys = Object.keys(value);
        var numeric = keys.length > 0 && keys.every(function (key) { return /^\d+$/.test(key); });
        if (numeric) {
            return keys.sort(function (a, b) { return parseInt(a, 10) - parseInt(b, 10); }).map(function (key) {
                return value[key];
            });
        }
        return [];
    }
    function setText(id, value, fallback) {
        var node = document.getElementById(id);
        if (!node) return;
        if (value === null || value === undefined || value === '') {
            node.textContent = fallback === undefined || fallback === null ? 'Unavailable' : String(fallback);
            return;
        }
        node.textContent = String(value);
    }
    function countValue(raw) {
        var parsed = parseInt(raw, 10);
        return isNaN(parsed) ? null : parsed;
    }
    function logError(err, phase) {
        var message = (err && err.message) ? String(err.message) : String(err || 'Unknown error');
        window.__csTeamDetailLastError = { phase: phase || 'unknown', message: message, at: Date.now() };
        if (window.console && console.warn) {
            console.warn('Customer Support team detail [' + (phase || 'unknown') + ']:', err);
        }
    }
    function failHard(err) {
        logError(err, 'load');
        ['csTdAgents', 'csTdOpen', 'csTdPending', 'csTdResolved'].forEach(function (id) {
            var node = document.getElementById(id);
            if (node && (node.textContent === '…' || node.textContent === '' || node.textContent === '...')) {
                node.textContent = 'Unavailable';
            }
        });
        var members = document.getElementById('csTdMembers');
        if (members) {
            var detail = (err && err.message) ? String(err.message) : 'The team response could not be rendered.';
            members.innerHTML = '<div class="cs-team-note">This team could not be loaded. ' + text(detail) + ' Back to Teams and the page actions remain available.</div>';
        }
    }
    function initials(name) {
        var out = '';
        String(name || '').split(/\s+/).forEach(function (part) {
            if (part && out.length < 2) out += part.charAt(0).toUpperCase();
        });
        return out || '--';
    }
    function extractTeam(payload) {
        if (!payload || typeof payload !== 'object') {
            return null;
        }
        if (payload.data && payload.data.team && typeof payload.data.team === 'object') {
            return payload.data.team;
        }
        if (payload.team && typeof payload.team === 'object') {
            return payload.team;
        }
        if (payload.data && payload.data.id && payload.data.name) {
            return payload.data;
        }
        return null;
    }
    function renderCore(team) {
        window.csTeamDetailId = String(team.id == null ? '' : team.id);
        setText('csTdName', team.name, 'Untitled team');
        setText('csTdId', window.csTeamDetailId, 'Unavailable');
        setText('csTdDescription', team.description, '');
        setText('csTdLevel', team.team_level_label || team.team_level, 'General');
        var productLabel = team.product;
        if (!productLabel || String(productLabel) === '') {
            if (String(team.product_coverage || '') === 'all') productLabel = 'All Products';
            else if (String(team.product_coverage || '') === 'legacy') productLabel = 'General';
            else productLabel = '';
        }
        setText('csTdProduct', productLabel, 'Unavailable');
        setText(
            'csTdBranches',
            team.branches_label || (String(team.branch_scope || '') === 'selected' ? 'Selected branches' : 'All Branches'),
            'All Branches'
        );
        var status = team.status != null && String(team.status) !== '' ? String(team.status) : '';
        var statusNode = document.getElementById('csTdStatus');
        if (statusNode) {
            statusNode.textContent = status !== '' ? status : 'Unavailable';
            statusNode.className = 'cs-team-status' + (status.toLowerCase() === 'inactive' ? ' inactive' : '');
        }
        var membersCount = countValue(team.members_count);
        var openCount = countValue(team.open_tickets);
        var pendingCount = countValue(team.pending_tickets);
        var resolvedCount = countValue(team.resolved_tickets);
        setText('csTdAgents', membersCount === null ? '' : membersCount, 'Unavailable');
        setText('csTdOpen', openCount === null ? '' : openCount, 'Unavailable');
        setText('csTdPending', pendingCount === null ? '' : pendingCount, 'Unavailable');
        setText('csTdResolved', resolvedCount === null ? '' : resolvedCount, 'Unavailable');
        setText('csTdAgentNote', membersCount === null ? '' : (membersCount + ' agents'), 'Members unavailable');

        setText('csTdConfigId', window.csTeamDetailId, 'Unavailable');
        setText('csTdConfigProduct', productLabel, 'Unavailable');
        setText('csTdConfigLevel', team.team_level_label || team.team_level, 'General');
        setText('csTdConfigLead', team.lead, 'Not assigned');
        setText('csTdConfigStatus', status, 'Unavailable');
        setText(
            'csTdConfigAssignment',
            (team.assignment_enabled === false || team.assignment_enabled === 0 || team.assignment_enabled === '0')
                ? 'Disabled'
                : 'Enabled',
            'Unavailable'
        );
        var escEnabled = !(team.escalation_enabled === false || team.escalation_enabled === 0 || team.escalation_enabled === '0' || team.escalation_enabled == null || team.escalation_enabled === '');
        var escLabel = 'Disabled';
        if (escEnabled) {
            var dest = team.escalate_to_team_name || (team.escalate_to_team_id ? ('Team #' + team.escalate_to_team_id) : 'No destination');
            var method = team.escalation_method_label || team.escalation_method || 'Both';
            escLabel = 'Enabled → ' + dest + ' (' + method + ')';
        }
        setText('csTdConfigEscalation', escLabel, 'Disabled');
        setText('csTdConfigOpen', openCount === null ? '' : openCount, '0');
        setText('csTdConfigPending', pendingCount === null ? '' : pendingCount, '0');
        return status;
    }
    function renderEdit(team, status, base) {
        var edit = document.getElementById('csEditTeamForm');
        if (edit) edit.action = base + '/' + encodeURIComponent(window.csTeamDetailId) + '/update';
        var remove = document.getElementById('csRemoveTeamForm');
        if (remove) remove.action = base + '/' + encodeURIComponent(window.csTeamDetailId) + '/remove';
        var name = document.getElementById('csEditTeamName');
        if (name) name.value = team.name || '';
        var description = document.getElementById('csEditTeamDescription');
        if (description) description.value = team.description || '';
        var assignment = document.getElementById('csEditTeamAssignment');
        if (assignment) {
            assignment.checked = !(team.assignment_enabled === false || team.assignment_enabled === 0 || team.assignment_enabled === '0');
        }
        var statusSelect = document.getElementById('csEditTeamStatus');
        if (statusSelect && status) statusSelect.value = status;
        var levelSelect = document.getElementById('csEditTeamLevel');
        if (levelSelect) levelSelect.value = team.team_level || 'general';
        var coverageSelect = document.getElementById('csEditProductCoverage');
        if (coverageSelect) {
            var coverage = team.product_coverage || 'legacy';
            coverageSelect.value = coverage;
            if (coverageSelect.value !== coverage) {
                coverageSelect.value = 'legacy';
            }
        }
        var branchScopeSelect = document.getElementById('csEditBranchScope');
        if (branchScopeSelect) {
            var scopeValue = team.branch_scope || 'company';
            branchScopeSelect.value = scopeValue;
            if (!team.actor_company_wide) {
                Array.prototype.forEach.call(branchScopeSelect.options, function (opt) {
                    if (opt.value === 'company' && scopeValue !== 'company') {
                        opt.disabled = true;
                    }
                });
                if (scopeValue !== 'company') {
                    branchScopeSelect.value = 'selected';
                } else {
                    branchScopeSelect.disabled = true;
                }
            }
        }
        var products = asArray(team.product_options);
        var productSelect = document.getElementById('csEditTeamProduct');
        var selectedBox = document.getElementById('csEditProductSelected');
        if (productSelect) {
            productSelect.innerHTML = products.map(function (product) {
                var id = product && product.id != null ? product.id : product;
                var label = product && product.name != null ? product.name : product;
                return '<option value="' + text(id) + '">' + text(label) + '</option>';
            }).join('');
            var productIds = asArray(team.product_ids);
            if (productIds.length) productSelect.value = String(productIds[0]);
        }
        if (selectedBox) {
            selectedBox.innerHTML = products.map(function (product) {
                var id = product && product.id != null ? product.id : product;
                var label = product && product.name != null ? product.name : product;
                var checked = asArray(team.product_ids).map(String).indexOf(String(id)) !== -1 ? ' checked' : '';
                return '<label style="display:flex;gap:8px;align-items:center;font-size:13px;margin:4px 0;"><input type="checkbox" name="product_ids[]" value="' + text(id) + '"' + checked + ' disabled><span>' + text(label) + '</span></label>';
            }).join('');
        }
        var branchBox = document.getElementById('csEditBranchBox');
        var branchOptions = asArray(team.branch_options);
        if (branchBox) {
            branchBox.innerHTML = branchOptions.map(function (branch) {
                if (!branch || typeof branch !== 'object') return '';
                var id = branch.id || branch.factor_branch_id;
                var label = branch.name || branch.branch_name || ('Branch #' + id);
                var checked = asArray(team.branch_ids).map(String).indexOf(String(id)) !== -1 ? ' checked' : '';
                return '<label style="display:flex;gap:8px;align-items:center;font-size:13px;margin:4px 0;"><input type="checkbox" name="branch_ids[]" value="' + text(id) + '"' + checked + ' disabled><span>' + text(label) + '</span></label>';
            }).join('') || '<div style="font-size:12px;color:var(--cs-text-subtle);">No authorized branches available from Factor verification.</div>';
        }
        function syncEditCoverage() {
            var mode = coverageSelect ? coverageSelect.value : 'single';
            var single = document.getElementById('csEditProductSingle');
            var selected = document.getElementById('csEditProductSelected');
            var allHint = document.getElementById('csEditProductAllHint');
            if (single) single.style.display = mode === 'single' ? '' : 'none';
            if (selected) selected.style.display = mode === 'selected' ? '' : 'none';
            if (allHint) allHint.style.display = (mode === 'all' || mode === 'legacy') ? '' : 'none';
            if (allHint && mode === 'legacy') {
                allHint.textContent = 'Historical General coverage is preserved. Changing coverage is required to switch to Single, Selected, or All Products.';
            } else if (allHint && mode === 'all') {
                allHint.textContent = 'Covers every eligible support-enabled product in this workspace.';
            }
            if (productSelect) productSelect.disabled = mode !== 'single';
            if (selectedBox) {
                Array.prototype.forEach.call(selectedBox.querySelectorAll('input[type="checkbox"]'), function (input) {
                    input.disabled = mode !== 'selected';
                });
            }
        }
        function syncEditBranches() {
            var selected = branchScopeSelect && branchScopeSelect.value === 'selected';
            if (branchBox) {
                branchBox.style.display = selected ? '' : 'none';
                Array.prototype.forEach.call(branchBox.querySelectorAll('input[type="checkbox"]'), function (input) {
                    input.disabled = !selected;
                });
            }
        }
        if (coverageSelect) coverageSelect.onchange = syncEditCoverage;
        if (branchScopeSelect) branchScopeSelect.onchange = syncEditBranches;
        syncEditCoverage();
        syncEditBranches();
        var leadSelect = document.getElementById('csEditTeamLead');
        if (leadSelect) {
            var leadHtml = '<option value="">Select team lead</option>';
            asArray(team.lead_options).forEach(function (lead) {
                if (!lead || typeof lead !== 'object') return;
                var personId = parseInt(lead.person_id, 10) || 0;
                if (!personId || !lead.name) return;
                leadHtml += '<option value="' + personId + '">' + text(lead.name) + (lead.designation ? ' - ' + text(lead.designation) : '') + '</option>';
            });
            leadSelect.innerHTML = leadHtml;
            leadSelect.value = String(parseInt(team.team_lead_person_id, 10) || '');
        }
        var escEnabled = document.getElementById('csEditEscalationEnabled');
        if (escEnabled) {
            escEnabled.checked = !(team.escalation_enabled === false || team.escalation_enabled === 0 || team.escalation_enabled === '0' || team.escalation_enabled == null || team.escalation_enabled === '');
        }
        var escMethod = document.getElementById('csEditEscalationMethod');
        if (escMethod) {
            escMethod.value = team.escalation_method || 'both';
            if (escMethod.value !== (team.escalation_method || 'both')) {
                escMethod.value = 'both';
            }
        }
        var escTeam = document.getElementById('csEditEscalateToTeam');
        if (escTeam) {
            var escOpts = asArray(team.escalation_team_options);
            var escHtml = '<option value="">Select destination team</option>';
            escOpts.forEach(function (opt) {
                if (!opt || typeof opt !== 'object') return;
                var id = parseInt(opt.id, 10) || 0;
                if (!id || !opt.name) return;
                escHtml += '<option value="' + id + '">' + text(opt.name) + '</option>';
            });
            escTeam.innerHTML = escHtml;
            escTeam.value = String(parseInt(team.escalate_to_team_id, 10) || '');
        }
    }
    function renderMembers(team) {
        var members = asArray(team.members);
        var memberNode = document.getElementById('csTdMembers');
        if (!memberNode) return;
        if (!members.length) {
            memberNode.innerHTML = '<div class="cs-team-note">No active E-Factor employees are currently members of this team. Use the Members page to add an employee from the central support workspace.</div>';
            return;
        }
        memberNode.innerHTML = members.map(function (member) {
            if (!member || typeof member !== 'object') {
                return '';
            }
            var memberName = member.name || 'Unknown';
            var role = member.role || 'Support Agent';
            var presence = member.presence_status || member.status || 'Offline';
            var open = countValue(member.open_tickets);
            open = open === null ? 0 : open;
            var max = member.max_active_tickets == null ? 10 : (countValue(member.max_active_tickets));
            max = max === null ? 10 : max;
            var capacity = max === 0 ? (open + ' open / unlimited') : (open + ' / ' + max + ' open');
            var meta = String(role);
            if (member.designation) meta += ' / ' + member.designation;
            else if (member.department) meta += ' / ' + member.department;
            var ready = member.routing_ready ? 'Routing ready' : (member.routing_block_reason || 'Not routable');
            return '<div class="cs-team-member-placeholder"><div class="cs-team-member-main"><div class="cs-team-member-avatar">' + initials(memberName) + '</div><div><div class="cs-team-member-name">' + text(memberName) + '</div><div class="cs-team-member-role">' + text(meta) + '</div></div></div><div class="cs-team-member-state">' + text(presence) + ' / ' + text(capacity) + '<div class="cs-team-member-role">' + text(ready) + '</div></div></div>';
        }).join('') + '<div class="cs-team-note">Showing live members from the central E-Factor support workspace. Assignment eligibility, presence, capacity, skills and routing readiness are managed from the Members page.</div>';
    }

    var endpoint = sameOriginUrl(<?= json_encode($csTdJson) ?>);
    var base = sameOriginUrl(<?= json_encode(site_url('customer-support/teams')) ?>);
    fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (response) {
            return response.text().then(function (raw) {
                var payload = null;
                try {
                    payload = raw ? JSON.parse(raw) : null;
                } catch (parseErr) {
                    parseErr.message = 'Team detail response was not JSON (' + response.status + ').';
                    throw parseErr;
                }
                if (!response.ok) {
                    var apiMessage = payload && payload.message ? String(payload.message) : ('Team detail request failed (' + response.status + ').');
                    throw new Error(apiMessage);
                }
                return payload;
            });
        })
        .then(function (payload) {
            var ok = !!(payload && (payload.success === true || payload.success === 1 || payload.success === 'true'));
            var team = extractTeam(payload);
            if (!ok || !team) {
                throw new Error((payload && payload.message) ? String(payload.message) : 'Team payload missing data.team.');
            }
            var status = '';
            try {
                status = renderCore(team) || '';
            } catch (coreErr) {
                failHard(coreErr);
                return;
            }
            try {
                renderEdit(team, status, base);
            } catch (editErr) {
                logError(editErr, 'edit');
            }
            try {
                renderMembers(team);
            } catch (memberErr) {
                logError(memberErr, 'members');
                var memberNode = document.getElementById('csTdMembers');
                if (memberNode) {
                    memberNode.innerHTML = '<div class="cs-team-note">Team header loaded, but members could not be rendered. Open Manage Members to continue.</div>';
                }
            }
        })
        .catch(failHard);
})();
<?php endif; ?>

</script>

