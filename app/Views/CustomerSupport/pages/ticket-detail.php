<?php

/*
|--------------------------------------------------------------------------
| Customer Support - Ticket Detail
|--------------------------------------------------------------------------
|
| CodeIgniter 4
| PHP 7.4.33 compatible.
|
*/


/*
|--------------------------------------------------------------------------
| Safe Input Defaults
|--------------------------------------------------------------------------
*/

$ticket =
    isset($ticket)
    && is_array($ticket)
        ? $ticket
        : array();

$csTicketJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csTicketJson !== '' && empty($ticket['id'])) {
    $ticket['id'] = '__CS_TICKET__';
}


$teams =
    isset($teams)
    && is_array($teams)
        ? $teams
        : array();


$teamMembers =
    isset($teamMembers)
    && is_array($teamMembers)
        ? $teamMembers
        : array();


$assignmentRules =
    isset($assignmentRules)
    && is_array($assignmentRules)
        ? $assignmentRules
        : array(
            'least_open' =>
                'Least Open Tickets',

            'round_robin' =>
                'Round Robin',

            'expertise' =>
                'Expertise Based'
        );


$assignment =
    isset($assignment)
    && is_array($assignment)
        ? $assignment
        : array();


$assignmentHistory =
    isset($assignmentHistory)
    && is_array($assignmentHistory)
        ? $assignmentHistory
        : array();


$customerSupportSuccess =
    isset(
        $customer_support_success
    )
        ? $customer_support_success
        : null;


$customerSupportError =
    isset(
        $customer_support_error
    )
        ? $customer_support_error
        : null;


$conversation =
    isset(
        $ticket['conversation']
    )
    && is_array(
        $ticket['conversation']
    )
        ? $ticket['conversation']
        : array();

if (
    isset($authorization['person']['id'])
    && (new \App\Services\CustomerSupport\PersonalSettingsService())->all((int) $authorization['person']['id'])['work.conversation_order'] === 'newest'
) {
    $conversation = array_reverse($conversation);
}


$activity =
    isset(
        $ticket['activity']
    )
    && is_array(
        $ticket['activity']
    )
        ? $ticket['activity']
        : array();


$sla =
    isset(
        $ticket['sla']
    )
    && is_array(
        $ticket['sla']
    )
        ? $ticket['sla']
        : array();


$slaStatus =
    isset($sla['status'])
        ? (string) $sla['status']
        : 'Not configured';

$slaConfigured =
    !empty($sla['configured']);

$slaPolicyName =
    isset($sla['policy_name'])
        ? (string) $sla['policy_name']
        : '';

$slaFirstResponse =
    isset($sla['first_response'])
    && is_array($sla['first_response'])
        ? $sla['first_response']
        : array();

$slaResolution =
    isset($sla['resolution'])
    && is_array($sla['resolution'])
        ? $sla['resolution']
        : array();

$slaEscalation =
    isset($sla['escalation'])
    && is_array($sla['escalation'])
        ? $sla['escalation']
        : array();

$slaStatusClass = 'sla-neutral';

if (
    $slaStatus === 'On Track'
    || $slaStatus === 'Met'
    || $slaStatus === 'Completed'
) {
    $slaStatusClass = 'sla-good';
} elseif ($slaStatus === 'Due Soon' || $slaStatus === 'At Risk') {
    $slaStatusClass = 'sla-warning';
} elseif ($slaStatus === 'Breached') {
    $slaStatusClass = 'sla-danger';
} elseif ($slaStatus === 'Paused') {
    $slaStatusClass = 'sla-paused';
}


/*
 * Build 13 Advanced SLA. Present only when the Build 13 tables are installed
 * and a policy matched, so the existing card keeps rendering unchanged
 * otherwise.
 */
$slaAdvanced =
    isset($sla['advanced'])
    && is_array($sla['advanced'])
    && !empty($sla['advanced']['available'])
        ? $sla['advanced']
        : array();

$slaFormatWorkingMinutes = function ($minutes) {
    if ($minutes === null || $minutes === '') {
        return '-';
    }

    $minutes = (int) $minutes;
    $negative = $minutes < 0;
    $minutes = abs($minutes);

    if ($minutes < 60) {
        $text = $minutes . 'm';
    } else {
        $hours = (int) floor($minutes / 60);
        $rest = $minutes % 60;

        if ($hours < 24) {
            $text = $hours . 'h' . ($rest > 0 ? ' ' . $rest . 'm' : '');
        } else {
            $days = (int) floor($hours / 24);
            $restHours = $hours % 24;
            $text = $days . 'd' . ($restHours > 0 ? ' ' . $restHours . 'h' : '');
        }
    }

    return $negative ? $text . ' over' : $text;
};

/**
 * One line per advanced metric: completed time, remaining working time or
 * breach overrun, plus the configured target.
 */
$slaAdvancedLine = function ($block) use ($slaFormatWorkingMinutes) {
    $block = is_array($block) ? $block : array();

    $target = isset($block['target_minutes']) && $block['target_minutes'] !== null
        ? 'Target ' . $slaFormatWorkingMinutes($block['target_minutes'])
        : 'No target';

    if (!empty($block['completed_at'])) {
        $consumed = isset($block['working_minutes']) && $block['working_minutes'] !== null
            ? $slaFormatWorkingMinutes($block['working_minutes'])
            : null;

        $prefix = !empty($block['breached_at'])
            ? 'Completed late'
            : 'Completed';

        return $prefix
            . ($consumed !== null ? ' in ' . $consumed : '')
            . ' · ' . $target;
    }

    if (
        isset($block['remaining_minutes'])
        && $block['remaining_minutes'] !== null
    ) {
        $remaining = (int) $block['remaining_minutes'];

        return ($remaining < 0
            ? 'Breached by ' . $slaFormatWorkingMinutes(abs($remaining))
            : $slaFormatWorkingMinutes($remaining) . ' remaining')
            . ' · ' . $target;
    }

    $stateLabel = isset($block['state_label'])
        ? (string) $block['state_label']
        : 'Not started';

    return $stateLabel . ' · ' . $target;
};


$lifecycle =
    isset($lifecycle)
    && is_array($lifecycle)
        ? $lifecycle
        : array();


$statusHistory =
    isset($lifecycle['history'])
    && is_array($lifecycle['history'])
        ? $lifecycle['history']
        : array();


/*
|--------------------------------------------------------------------------
| Build 09 Authorization
|--------------------------------------------------------------------------
*/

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

$canPermission =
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

$canTicketAssign =
    $canPermission('ticket.assign');

$canTicketReassign =
    $canPermission('ticket.reassign');

$canTicketAutoAssign =
    $canPermission('ticket.auto_assign');

$canTicketUnassign =
    $canPermission('ticket.unassign');

$escalationContext =
    isset($escalationContext) && is_array($escalationContext)
        ? $escalationContext
        : array();

$canEscalateTicket =
    !empty($escalationContext['can_escalate'])
    || (
        $csTicketJson !== ''
        && $canPermission('ticket.escalate')
    );

$canTicketReply =
    $canPermission('ticket.reply');

$canTicketInternalNote =
    $canPermission('ticket.internal_note');

$canTicketAttach =
    $canPermission('ticket.attach');

$canTicketChangeStatus =
    $canPermission('ticket.change_status');

$canTicketResolve =
    $canPermission('ticket.resolve');

$canTicketClose =
    $canPermission('ticket.close');

$canTicketReopen =
    $canPermission('ticket.reopen');

$canTicketViewAssignmentHistory =
    $canPermission(
        'ticket.view_assignment_history'
    );

$canSlaManage =
    $canPermission('sla.manage');

$initialComposerMode =
    $canTicketReply
        ? 'reply'
        : (
            $canTicketInternalNote
                ? 'internal'
                : 'none'
        );


/*
|--------------------------------------------------------------------------
| Ticket Value Helper
|--------------------------------------------------------------------------
*/

$getTicketValue =
    function (
        $key,
        $default = ''
    ) use ($ticket) {

        if (
            !isset(
                $ticket[$key]
            )
            ||
            $ticket[$key] === null
            ||
            $ticket[$key] === ''
        ) {

            return $default;
        }


        return $ticket[$key];
    };


/*
|--------------------------------------------------------------------------
| Main Ticket Fields
|--------------------------------------------------------------------------
*/

$ticketId =
    (string)
    $getTicketValue(
        'id',
        ''
    );


$ticketSubject =
    (string)
    $getTicketValue(
        'subject',
        'Untitled Ticket'
    );


$ticketIsInternalRequester =
    (string) $getTicketValue('requester_kind', '') === 'internal';


$ticketCustomer =
    (string)
    $getTicketValue(
        'customer',
        $ticketIsInternalRequester ? 'Internal E-Factor User' : 'Unknown Customer'
    );


$ticketCompany =
    $ticketIsInternalRequester
        ? 'Not an external customer'
        : (string)
            $getTicketValue(
                'company',
                $ticketCustomer
            );


$ticketProduct =
    (string)
    $getTicketValue(
        'product',
        'Unmapped'
    );


$ticketPriority =
    (string)
    $getTicketValue(
        'priority',
        'Medium'
    );


$ticketStatus =
    (string)
    $getTicketValue(
        'status',
        'New'
    );


$lifecycleCurrentStatus =
    isset($lifecycle['current_status'])
    && trim((string) $lifecycle['current_status']) !== ''
        ? (string) $lifecycle['current_status']
        : $ticketStatus;


$lifecycleAllowedTransitions =
    isset($lifecycle['allowed_transitions'])
    && is_array($lifecycle['allowed_transitions'])
        ? $lifecycle['allowed_transitions']
        : array();


$lifecycleCanResolve =
    !empty($lifecycle['can_resolve'])
    && $canTicketResolve;


$lifecycleCanClose =
    !empty($lifecycle['can_close'])
    && $canTicketClose;


$lifecycleCanReopen =
    !empty($lifecycle['can_reopen'])
    && $canTicketReopen;


$lifecycleIsClosed =
    !empty($lifecycle['is_closed'])
    || strcasecmp($ticketStatus, 'Closed') === 0;


$ticketResolved =
    (string)
    $getTicketValue(
        'resolved',
        ''
    );


$ticketClosed =
    (string)
    $getTicketValue(
        'closed',
        ''
    );


$ticketSource =
    (string)
    $getTicketValue(
        'source',
        'Internal'
    );


$ticketCreated =
    (string)
    $getTicketValue(
        'created',
        '-'
    );


$ticketUpdated =
    (string)
    $getTicketValue(
        'updated',
        '-'
    );


/*
|--------------------------------------------------------------------------
| Current Assignment
|--------------------------------------------------------------------------
|
| AssignmentService session data takes priority over base ticket assignment.
|
*/

$currentTeam =
    isset(
        $assignment['team']
    )
    &&
    trim(
        (string)
        $assignment['team']
    ) !== ''
        ? trim(
            (string)
            $assignment['team']
        )
        : (string)
            $getTicketValue(
                'team',
                'Unassigned'
            );


$currentAgent =
    isset(
        $assignment['agent']
    )
    &&
    trim(
        (string)
        $assignment['agent']
    ) !== ''
        ? trim(
            (string)
            $assignment['agent']
        )
        : (string)
            $getTicketValue(
                'agent',
                'Unassigned'
            );


$currentAgentId =
    isset(
        $assignment['agent_id']
    )
        ? (string)
            $assignment['agent_id']
        : '';


$isAssigned =
    $currentAgent !== ''
    &&
    strcasecmp(
        $currentAgent,
        'Unassigned'
    ) !== 0;


/*
|--------------------------------------------------------------------------
| Ticket Status Style
|--------------------------------------------------------------------------
*/

$statusClass =
    'status-new';


switch ($ticketStatus) {

    case 'Open':

        $statusClass =
            'status-open';

        break;


    case 'In Progress':

        $statusClass =
            'status-progress';

        break;


    case 'Pending Customer':

        $statusClass =
            'status-pending';

        break;


    case 'Resolved':

        $statusClass =
            'status-resolved';

        break;


    case 'Closed':

        $statusClass =
            'status-closed';

        break;


    case 'New':

    default:

        $statusClass =
            'status-new';

        break;
}


/*
|--------------------------------------------------------------------------
| Agent Initials
|--------------------------------------------------------------------------
*/

$agentInitials =
    'UA';


if ($isAssigned) {

    $nameParts =
        preg_split(
            '/\s+/',
            trim(
                $currentAgent
            )
        );


    $initials =
        '';


    if (
        !empty(
            $nameParts[0]
        )
    ) {

        $initials .=
            substr(
                $nameParts[0],
                0,
                1
            );
    }


    if (
        !empty(
            $nameParts[1]
        )
    ) {

        $initials .=
            substr(
                $nameParts[1],
                0,
                1
            );
    }


    if (
        $initials === ''
    ) {

        $initials =
            substr(
                $currentAgent,
                0,
                2
            );
    }


    $agentInitials =
        strtoupper(
            $initials
        );
}


/*
|--------------------------------------------------------------------------
| History Time Formatter
|--------------------------------------------------------------------------
*/

$formatHistoryTime =
    function ($value) {

        $value =
            trim(
                (string)
                $value
            );


        if ($value === '') {

            return '';
        }


        $timestamp =
            strtotime(
                $value
            );


        if (!$timestamp) {

            return $value;
        }


        return date(
            'M d, Y h:i A',
            $timestamp
        );
    };


/*
|--------------------------------------------------------------------------
| Assignment URLs
|--------------------------------------------------------------------------
|
| Existing assignment:
|     POST /reassign
|
| New assignment:
|     POST /assign
|
*/

$manualAssignmentAction =
    site_url(
        'customer-support/tickets/'
        .
        rawurlencode(
            $ticketId
        )
        .
        (
            $isAssigned
                ? '/reassign'
                : '/assign'
        )
    );


$autoAssignmentAction =
    site_url(
        'customer-support/tickets/'
        .
        rawurlencode(
            $ticketId
        )
        .
        '/auto-assign'
    );


$unassignAction =
    site_url(
        'customer-support/tickets/'
        .
        rawurlencode(
            $ticketId
        )
        .
        '/unassign'
    );

$escalateAction =
    site_url(
        'customer-support/tickets/'
        . rawurlencode($ticketId)
        . '/escalate'
    );


$statusChangeAction =
    site_url(
        'customer-support/tickets/'
        . rawurlencode($ticketId)
        . '/status'
    );


$resolveAction =
    site_url(
        'customer-support/tickets/'
        . rawurlencode($ticketId)
        . '/resolve'
    );


$closeAction =
    site_url(
        'customer-support/tickets/'
        . rawurlencode($ticketId)
        . '/close'
    );


$reopenAction =
    site_url(
        'customer-support/tickets/'
        . rawurlencode($ticketId)
        . '/reopen'
    );

?>


<style>

/* =========================================================
   PAGE
   ========================================================= */

.ticket-detail-page {

    width:
        100%;

    min-width:
        0;
}


/* =========================================================
   TOP BAR
   ========================================================= */

.ticket-detail-top {

    display:
        flex;

    align-items:
        center;

    justify-content:
        space-between;

    flex-wrap:
        wrap;

    gap:
        12px 16px;

    margin-bottom:
        18px;
}


.ticket-detail-back {

    display:
        inline-flex;

    align-items:
        center;

    gap:
        6px;

    border:
        0;

    background:
        transparent;

    color:
        var(--cs-text-muted);

    font-family:
        inherit;

    font-size:
        13px;

    font-weight:
        700;

    cursor:
        pointer;
}


.ticket-detail-back:hover {

    color:
        var(--cs-brand);
}


.ticket-detail-actions {

    display:
        flex;

    align-items:
        center;

    gap:
        8px;

    flex-wrap:
        wrap;
}


.ticket-detail-button {

    height:
        34px;

    padding:
        0 12px;

    border:
        1px solid #d3dbe8;

    border-radius:
        10px;

    background:
        #ffffff;

    color:
        #475569;

    font-family:
        inherit;

    font-size:
        12.5px;

    font-weight:
        700;

    cursor:
        pointer;
}


.ticket-detail-button:hover {

    background:
        #f8fafc;
}


.ticket-detail-button.primary {

    border-color:
        var(--cs-brand);

    background:
        var(--cs-brand);

    color:
        #ffffff;
}


.ticket-detail-button.primary:hover {

    background:
        var(--cs-brand-strong);
}


.ticket-detail-button.danger {

    border-color:
        #fecaca;

    background:
        #ffffff;

    color:
        #b91c1c;
}


.ticket-detail-button.danger:hover {

    background:
        #fef2f2;
}


.ticket-detail-button:disabled {

    opacity:
        .55;

    cursor:
        not-allowed;
}


/* =========================================================
   ALERTS
   ========================================================= */

.ticket-alert {

    display:
        flex;

    align-items:
        flex-start;

    gap:
        9px;

    margin-bottom:
        15px;

    padding:
        11px 13px;

    border-radius:
        12px;

    font-size:
        13px;

    line-height:
        1.5;

    font-weight:
        600;
}


.ticket-alert-success {

    border:
        1px solid #bbf7d0;

    background:
        #f0fdf4;

    color:
        #166534;
}


.ticket-alert-error {

    border:
        1px solid #fecaca;

    background:
        #fef2f2;

    color:
        #991b1b;
}


/* =========================================================
   TICKET HEADING
   ========================================================= */

.ticket-detail-heading {

    padding:
        18px;

    margin-bottom:
        15px;

    border:
        1px solid #e4e9f2;

    border-radius:
        14px;

    background:
        #ffffff;
}


.ticket-detail-heading-top {

    display:
        flex;

    align-items:
        flex-start;

    justify-content:
        space-between;

    gap:
        16px;
}


.ticket-number {

    color:
        var(--cs-brand);

    font-size:
        12.5px;

    font-weight:
        800;

    white-space:
        nowrap;
}


.ticket-detail-subject {

    margin:
        7px 0 0;

    color:
        #0f172a;

    font-size:
        22px;

    line-height:
        1.3;

    font-weight:
        700;
}


.ticket-detail-meta {

    display:
        flex;

    flex-wrap:
        wrap;

    gap:
        7px;

    margin-top:
        12px;
}


.ticket-meta-pill {

    padding:
        5px 8px;

    border:
        1px solid #e4e9f2;

    border-radius:
        8px;

    color:
        var(--cs-text-muted);

    font-size:
        12px;
}


.ticket-meta-pill strong {

    color:
        #334155;
}


/* =========================================================
   STATUS
   ========================================================= */

.ticket-status {

    display:
        inline-flex;

    align-items:
        center;

    min-height:
        24px;

    padding:
        0 9px;

    border-radius:
        999px;

    font-size:
        12px;

    font-weight:
        800;

    white-space:
        nowrap;
}


.status-new {

    background:
        var(--cs-brand-soft);

    color:
        var(--cs-brand-strong);
}


.status-open {

    background:
        #eef6ff;

    color:
        var(--cs-brand);
}


.status-progress {

    background:
        var(--cs-brand-soft);

    color:
        var(--cs-brand);
}


.status-pending {

    background:
        #fff7ed;

    color:
        #c2410c;
}


.status-resolved {

    background:
        #ecfdf5;

    color:
        #047857;
}


.status-closed {

    background:
        #f1f5f9;

    color:
        var(--cs-text-muted);
}


/* =========================================================
   MAIN GRID
   ========================================================= */

.ticket-detail-grid {

    display:
        grid;

    grid-template-columns:
        minmax(0, 1fr)
        minmax(260px, 340px);

    gap:
        16px;

    align-items:
        start;
}


.ticket-detail-main {

    min-width:
        0;

    display:
        flex;

    flex-direction:
        column;

    gap:
        16px;
}


.ticket-source-panel {

    overflow:
        hidden;

    border:
        1px solid #e4e9f2;

    border-radius:
        14px;

    background:
        #ffffff;
}


.ticket-source-body {

    padding:
        14px 17px 16px;
}


.ticket-source-item + .ticket-source-item {

    margin-top:
        12px;

    padding-top:
        12px;

    border-top:
        1px solid #eef1f7;
}


.ticket-source-row {

    display:
        grid;

    grid-template-columns:
        92px minmax(0, 1fr);

    gap:
        8px 12px;

    align-items:
        baseline;

    padding:
        3px 0;
}


.ticket-source-label {

    color:
        #94a3b8;

    font-size:
        12px;

    font-weight:
        600;
}


.ticket-source-value {

    color:
        #0f172a;

    font-size:
        13px;

    font-weight:
        700;

    word-break:
        break-word;
}


.ticket-source-link {

    display:
        inline-flex;

    align-items:
        center;

    margin-top:
        10px;

    color:
        var(--cs-brand);

    font-size:
        12.5px;

    font-weight:
        700;

    text-decoration:
        none;
}


.ticket-source-link:hover {

    text-decoration:
        underline;
}


.ticket-detail-main > .ticket-side-panel {

    width:
        100%;
}


.ticket-detail-main .sla-metrics {

    display:
        grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap:
        4px 20px;
}


.ticket-detail-main .sla-metric {

    flex-direction:
        column;

    align-items:
        flex-start;
}


.ticket-detail-main .sla-metric-value {

    text-align:
        left;
}


.ticket-detail-main .sla-advanced {

    display:
        grid;

    grid-template-columns:
        repeat(3, minmax(0, 1fr));

    gap:
        8px 16px;

    align-items:
        start;
}


.ticket-detail-main .sla-advanced-note,
.ticket-detail-main .sla-advanced-actions,
.ticket-detail-main .sla-advanced > .sla-metric-label {

    grid-column:
        1 / -1;
}


/* =========================================================
   COMMON CARDS
   ========================================================= */

.ticket-conversation,
.ticket-side-panel {

    overflow:
        hidden;

    border:
        1px solid #e4e9f2;

    border-radius:
        14px;

    background:
        #ffffff;
}


.ticket-section-header {

    min-height:
        52px;

    display:
        flex;

    align-items:
        center;

    justify-content:
        space-between;

    gap:
        12px;

    padding:
        0 17px;

    border-bottom:
        1px solid #eef1f7;
}


.ticket-section-title {

    margin:
        0;

    color:
        #0f172a;

    font-size:
        13.5px;

    font-weight:
        800;
}


.ticket-section-count {

    min-width:
        22px;

    padding:
        3px 6px;

    border-radius:
        999px;

    background:
        #f1f5f9;

    color:
        var(--cs-text-muted);

    font-size:
        11px;

    font-weight:
        800;

    text-align:
        center;
}


/* =========================================================
   CONVERSATION
   ========================================================= */

.ticket-conversation-body {

    padding:
        18px;
}


.message {

    display:
        flex;

    gap:
        10px;

    margin-bottom:
        18px;
}


.message:last-child {

    margin-bottom:
        0;
}


.message-avatar {

    width:
        30px;

    height:
        30px;

    display:
        inline-flex;

    align-items:
        center;

    justify-content:
        center;

    flex-shrink:
        0;

    border-radius:
        50%;

    background:
        var(--cs-brand-soft);

    color:
        var(--cs-brand);

    font-size:
        12px;

    font-weight:
        800;
}


.message.agent
.message-avatar {

    background:
        var(--cs-brand-soft);

    color:
        var(--cs-brand);
}


.message.internal
.message-avatar {

    background:
        #fff7ed;

    color:
        #c2410c;
}


.message-content {

    min-width:
        0;

    flex:
        1;
}


.message-header {

    display:
        flex;

    align-items:
        baseline;

    justify-content:
        space-between;

    flex-wrap:
        wrap;

    gap:
        4px 12px;

    margin-bottom:
        5px;
}


.message-name {

    color:
        #334155;

    font-size:
        13px;

    font-weight:
        800;
}


.message-time {

    margin-left:
        auto;

    color:
        #94a3b8;

    font-size:
        12px;

    white-space:
        nowrap;
}


.message-bubble {

    padding:
        11px 12px;

    border:
        1px solid #e4e9f2;

    border-radius:
        10px;

    background:
        #f8fafc;

    color:
        #475569;

    font-size:
        13px;

    line-height:
        1.6;

    white-space:
        pre-wrap;

    word-break:
        break-word;
}


.message.agent
.message-bubble {

    background:
        #f8fbff;
}


.message.internal
.message-bubble {

    border-color:
        #fed7aa;

    background:
        #fffaf5;
}


.message-attachments {

    display:
        grid;

    grid-template-columns:
        repeat(
            auto-fit,
            minmax(
                180px,
                1fr
            )
        );

    gap:
        9px;

    margin-top:
        9px;
}


.message-attachment {

    overflow:
        hidden;

    border:
        1px solid #e4e9f2;

    border-radius:
        12px;

    background:
        #ffffff;
}


.message.internal
.message-attachment {

    border-color:
        #fed7aa;

    background:
        #fffdf9;
}


.message-attachment-preview {

    display:
        block;

    width:
        100%;

    height:
        150px;

    object-fit:
        contain;

    background:
        #f8fafc;

    border-bottom:
        1px solid #eef1f7;
}


.message-attachment-body {

    padding:
        9px;
}


.message-attachment-name {

    overflow:
        hidden;

    color:
        #334155;

    font-size:
        12px;

    font-weight:
        800;

    text-overflow:
        ellipsis;

    white-space:
        nowrap;
}


.message-attachment-meta {

    margin-top:
        4px;

    color:
        #94a3b8;

    font-size:
        11px;
}


.message-attachment-actions {

    display:
        flex;

    align-items:
        center;

    gap:
        10px;

    margin-top:
        7px;
}


.message-attachment-link {

    color:
        var(--cs-brand);

    font-size:
        11px;

    font-weight:
        800;

    text-decoration:
        none;
}


.message-attachment-link:hover {

    text-decoration:
        underline;
}


/* =========================================================
   EMPTY STATE
   ========================================================= */

.ticket-empty-block {

    padding:
        28px 16px;

    border:
        1px dashed #d3dbe8;

    border-radius:
        12px;

    background:
        #f8fafc;

    text-align:
        center;
}


.ticket-empty-title {

    color:
        #334155;

    font-size:
        13px;

    font-weight:
        800;
}


.ticket-empty-text {

    margin-top:
        5px;

    color:
        #94a3b8;

    font-size:
        12px;

    line-height:
        1.5;
}


/* =========================================================
   COMPOSER
   ========================================================= */

.ticket-composer {

    padding:
        15px 17px;

    border-top:
        1px solid #eef1f7;
}


.composer-tabs {

    display:
        flex;

    gap:
        4px;

    margin-bottom:
        10px;
}


.composer-tab {

    min-height:
        32px;

    height:
        auto;

    padding:
        6px 9px;

    border:
        0;

    border-radius:
        8px;

    background:
        transparent;

    color:
        var(--cs-text-muted);

    font-family:
        inherit;

    font-size:
        12.5px;

    font-weight:
        700;

    cursor:
        pointer;
}


.composer-tab.active {

    background:
        var(--cs-brand-soft);

    color:
        var(--cs-brand);
}


.composer-input {

    width:
        100%;

    min-height:
        90px;

    padding:
        11px;

    resize:
        vertical;

    border:
        1px solid #d3dbe8;

    border-radius:
        10px;

    outline:
        none;

    color:
        #334155;

    font-family:
        inherit;

    font-size:
        13px;
}


.composer-input:focus {

    border-color:
        var(--cs-brand-soft-2);

    box-shadow:
        0 0 0 3px
        rgba(
            37,
            99,
            235,
            .08
        );
}


.composer-footer {

    display:
        flex;

    align-items:
        center;

    justify-content:
        space-between;

    gap:
        10px;

    margin-top:
        9px;
}


.attach-button {

    border:
        0;

    background:
        transparent;

    color:
        var(--cs-text-muted);

    font-family:
        inherit;

    font-size:
        12.5px;

    font-weight:
        700;

    cursor:
        pointer;
}


.composer-file-input {

    position:
        absolute;

    width:
        1px;

    height:
        1px;

    overflow:
        hidden;

    clip:
        rect(
            0,
            0,
            0,
            0
        );

    white-space:
        nowrap;
}


.composer-attachments {

    display:
        none;

    gap:
        7px;

    flex-wrap:
        wrap;

    margin-top:
        9px;
}


.composer-attachments.has-files {

    display:
        flex;
}


.composer-attachment-chip {

    display:
        inline-flex;

    align-items:
        center;

    gap:
        7px;

    max-width:
        100%;

    padding:
        6px 8px;

    border:
        1px solid #d3dbe8;

    border-radius:
        10px;

    background:
        #f8fafc;

    color:
        #475569;

    font-size:
        11px;
}


.composer-attachment-chip-name {

    max-width:
        220px;

    overflow:
        hidden;

    text-overflow:
        ellipsis;

    white-space:
        nowrap;
}


.composer-attachment-chip-remove {

    width:
        18px;

    height:
        18px;

    display:
        inline-flex;

    align-items:
        center;

    justify-content:
        center;

    padding:
        0;

    border:
        0;

    border-radius:
        50%;

    background:
        #dfe5ee;

    color:
        #475569;

    font-size:
        13px;

    line-height:
        1;

    cursor:
        pointer;
}


.composer-attachment-help {

    width:
        100%;

    margin-top:
        2px;

    color:
        #94a3b8;

    font-size:
        11px;

    line-height:
        1.4;
}


.send-button {

    height:
        32px;

    padding:
        0 13px;

    border:
        0;

    border-radius:
        10px;

    background:
        var(--cs-brand);

    color:
        #ffffff;

    font-family:
        inherit;

    font-size:
        12.5px;

    font-weight:
        800;

    cursor:
        pointer;
}


.ticket-readonly-composer {
    border: 1px dashed #d4dbe6;
    border-radius: 16px;
    padding: 15px 17px;
    border-top: 1px solid #eef1f7;
    background: #f8fafc;
}

.cs-kb-ticket-panel {
    margin: 0;
    padding: 14px 17px 16px;
    border: 0;
    border-top: 1px solid #eef1f7;
    border-radius: 0;
    background: var(--cs-surface);
}

.cs-kb-ticket-panel h3 {
    margin: 0 0 10px;
    color: var(--cs-text);
    font-size: 13.5px;
    font-weight: 800;
}

.cs-kb-ticket-search {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
}

.cs-kb-ticket-search input {
    flex: 1 1 auto;
    min-width: 0;
    min-height: 40px;
    height: 40px;
    padding: 0 12px;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
}

.cs-kb-ticket-search .ticket-detail-button {
    flex: 0 0 auto;
    height: 40px;
    min-height: 40px;
}

.cs-kb-ticket-item {
    padding: 8px 0;
    border-top: 1px solid #e5e9f1;
}

.cs-kb-ticket-item strong {
    display: block;
}

.cs-kb-ticket-item small {
    color: var(--cs-text-muted);
}

.cs-kb-ticket-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 6px;
}


.ticket-readonly-title {

    color:
        #334155;

    font-size:
        13px;

    font-weight:
        800;
}


.ticket-readonly-text {

    margin-top:
        4px;

    color:
        var(--cs-text-muted);

    font-size:
        12px;

    line-height:
        1.5;
}


/* =========================================================
   SIDEBAR
   ========================================================= */

.ticket-sidebar {

    display:
        flex;

    flex-direction:
        column;

    gap:
        15px;
}


.ticket-side-body {

    padding:
        15px;
}


.detail-row {

    display:
        flex;

    justify-content:
        space-between;

    gap:
        15px;

    padding:
        9px 0;

    border-bottom:
        1px solid #f1f5f9;
}


.detail-row:last-child {

    border-bottom:
        0;
}


.detail-label {

    color:
        #94a3b8;

    font-size:
        12px;
}


.detail-value {

    max-width:
        175px;

    color:
        #334155;

    font-size:
        12.5px;

    font-weight:
        700;

    text-align:
        right;

    word-break:
        break-word;
}


/* =========================================================
   CUSTOMER SATISFACTION (ticket sidebar)
   ========================================================= */

.csat-ticket-panel .ticket-side-body {
    padding: 12px 17px 16px;
}

.csat-field {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
}

.csat-field:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.csat-field:first-child {
    padding-top: 2px;
}

.csat-field-label {
    color: #94a3b8;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
}

.csat-field-value {
    color: #334155;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.45;
    text-align: left;
    word-break: break-word;
    max-width: 100%;
}

.csat-field-value.csat-rating {
    color: #d97706;
    letter-spacing: .5px;
}

.csat-field-value.csat-comment {
    font-weight: 500;
    white-space: pre-wrap;
}

.csat-status-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 9px;
    border-radius: 999px;
    background: var(--cs-brand-soft);
    color: var(--cs-brand-deep);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .02em;
}

.csat-status-pill.is-submitted {
    background: #edfdf4;
    color: #166534;
}

.csat-status-pill.is-sent,
.csat-status-pill.is-scheduled {
    background: #fff9e8;
    color: #92400e;
}

.csat-status-pill.is-expired,
.csat-status-pill.is-cancelled {
    background: #fff2f1;
    color: #991b1b;
}


/* =========================================================
   ASSIGNMENT SUMMARY
   ========================================================= */

.assignment-summary {

    display:
        flex;

    flex-direction:
        column;

    gap:
        10px;
}


.assignment-summary-main {

    display:
        flex;

    align-items:
        center;

    gap:
        10px;
}


.assignment-avatar {

    width:
        34px;

    height:
        34px;

    display:
        inline-flex;

    align-items:
        center;

    justify-content:
        center;

    border-radius:
        12px;

    background:
        var(--cs-brand-soft);

    color:
        var(--cs-brand);

    font-size:
        13px;

    font-weight:
        800;
}


.assignment-summary-copy {

    min-width:
        0;
}


.assignment-summary-name {

    color:
        #0f172a;

    font-size:
        13px;

    font-weight:
        800;
}


.assignment-summary-team {

    margin-top:
        3px;

    color:
        var(--cs-text-muted);

    font-size:
        12px;
}


.assignment-meta {

    display:
        flex;

    flex-wrap:
        wrap;

    gap:
        6px;
}


.assignment-type {

    display:
        inline-flex;

    align-items:
        center;

    width:
        fit-content;

    padding:
        4px 7px;

    border-radius:
        999px;

    background:
        #f8fafc;

    color:
        var(--cs-text-muted);

    font-size:
        11px;

    font-weight:
        800;
}


.assignment-action {

    width:
        100%;

    height:
        32px;

    border:
        1px solid #d3dbe8;

    border-radius:
        10px;

    background:
        #ffffff;

    color:
        #334155;

    font-family:
        inherit;

    font-size:
        12.5px;

    font-weight:
        800;

    cursor:
        pointer;
}


.assignment-action:hover {

    background:
        #f8fafc;
}


.assignment-action.danger {

    margin-top:
        8px;

    border-color:
        #fecaca;

    color:
        #b91c1c;
}


.assignment-action.danger:hover {

    background:
        #fef2f2;
}


.assignment-action:disabled {

    opacity:
        .55;

    cursor:
        not-allowed;
}


/* =========================================================
   SLA
   ========================================================= */

.sla-box {

    padding:
        12px;

    border:
        1px solid #dfe5ee;

    border-radius:
        12px;

    background:
        #f8fafc;
}

.sla-box.sla-good {
    border-color: #bbf7d0;
    background: #f0fdf4;
}

.sla-box.sla-warning {
    border-color: #fde68a;
    background: #fffbeb;
}

.sla-box.sla-danger {
    border-color: #fecaca;
    background: #fef2f2;
}

.sla-box.sla-paused {
    border-color: var(--cs-brand-soft-2);
    background: var(--cs-brand-soft);
}

.sla-label {

    color:
        #334155;

    font-size:
        12.5px;

    font-weight:
        800;
}

.sla-policy {
    margin-top: 3px;
    color: var(--cs-text-muted);
    font-size: 11px;
}

.sla-time {

    margin-top:
        6px;

    color:
        #334155;

    font-size:
        12.5px;

    line-height:
        1.5;

    font-weight:
        700;
}

.sla-metrics {
    margin-top: 10px;
    padding-top: 9px;
    border-top: 1px solid rgba(148, 163, 184, .25);
}

.sla-metric {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 4px 0;
}

.sla-metric-label {
    color: var(--cs-text-muted);
    font-size: 11px;
}

.sla-metric-value {
    color: #334155;
    font-size: 11px;
    font-weight: 800;
    text-align: right;
}

.sla-advanced {
    margin-top: 10px;
    padding-top: 9px;
    border-top: 1px solid rgba(148, 163, 184, .25);
}

.sla-advanced-row {
    padding: 4px 0;
}

.sla-advanced-head {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    align-items: center;
}

.sla-advanced-name {
    color: var(--cs-text-muted);
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.sla-advanced-state {
    font-size: 10.5px;
    font-weight: 800;
    padding: 1px 5px;
    border-radius: 999px;
    border: 1px solid rgba(148, 163, 184, .35);
    color: #475569;
    background: #f8fafc;
    text-transform: uppercase;
}

.sla-advanced-state.is-good {
    border-color: #bbf7d0;
    background: #f0fdf4;
    color: #166534;
}

.sla-advanced-state.is-warn {
    border-color: #fde68a;
    background: #fffbeb;
    color: #92400e;
}

.sla-advanced-state.is-bad {
    border-color: #fecaca;
    background: #fef2f2;
    color: #991b1b;
}

.sla-advanced-detail {
    margin-top: 2px;
    color: #334155;
    font-size: 11px;
    font-weight: 700;
}

.sla-advanced-note {
    margin-top: 8px;
    color: var(--cs-brand-strong);
    font-size: 11px;
    font-weight: 700;
}

.sla-advanced-actions {
    margin-top: 9px;
}

.sla-advanced-btn {
    border: 1px solid #cbd5f5;
    background: var(--cs-brand-soft);
    color: var(--cs-brand-deep);
    font-size: 11px;
    font-weight: 800;
    padding: 4px 8px;
    border-radius: 8px;
    cursor: pointer;
}


/* =========================================================
   ACTIVITY + ASSIGNMENT HISTORY
   ========================================================= */

.activity-item,
.assignment-history-item {

    position:
        relative;

    padding:
        0 0 15px 17px;
}


.activity-item:last-child,
.assignment-history-item:last-child {

    padding-bottom:
        0;
}


.activity-dot,
.assignment-history-dot {

    position:
        absolute;

    top:
        3px;

    left:
        0;

    width:
        7px;

    height:
        7px;

    border-radius:
        50%;

    background:
        var(--cs-brand);
}


.assignment-history-dot {

    background:
        var(--cs-brand);
}


.activity-item:not(:last-child)::before,
.assignment-history-item:not(:last-child)::before {

    content:
        '';

    position:
        absolute;

    top:
        10px;

    bottom:
        0;

    left:
        3px;

    width:
        1px;

    background:
        #e4e9f2;
}


.activity-event,
.assignment-history-event {

    color:
        #334155;

    font-size:
        12.5px;

    font-weight:
        800;
}


.activity-description,
.assignment-history-description {

    margin-top:
        3px;

    color:
        var(--cs-text-muted);

    font-size:
        12px;

    line-height:
        1.45;
}


.activity-time,
.assignment-history-time {

    margin-top:
        3px;

    color:
        #94a3b8;

    font-size:
        11px;
}


/* =========================================================
   ASSIGNMENT MODAL
   ========================================================= */

.assignment-modal-backdrop {

    position:
        fixed;

    inset:
        0;

    z-index:
        9999;

    display:
        none;

    align-items:
        center;

    justify-content:
        center;

    padding:
        20px;

    background:
        rgba(
            15,
            23,
            42,
            .45
        );
}


.assignment-modal-backdrop.is-open {

    display:
        flex;
}


.assignment-modal {

    width:
        min(
            540px,
            100%
        );

    max-height:
        calc(
            100vh - 40px
        );

    overflow-y:
        auto;

    border:
        1px solid #dfe5ee;

    border-radius:
        16px;

    background:
        #ffffff;

    box-shadow:
        0 24px 70px
        rgba(
            15,
            23,
            42,
            .20
        );
}


.assignment-modal-header {

    display:
        flex;

    align-items:
        flex-start;

    justify-content:
        space-between;

    gap:
        15px;

    padding:
        17px 18px;

    border-bottom:
        1px solid #eef1f7;
}


.assignment-modal-title {

    margin:
        0;

    color:
        #0f172a;

    font-size:
        16px;

    font-weight:
        800;
}


.assignment-modal-subtitle {

    margin:
        4px 0 0;

    color:
        var(--cs-text-muted);

    font-size:
        12px;

    line-height:
        1.4;
}


.assignment-modal-close {

    width:
        28px;

    height:
        28px;

    border:
        0;

    border-radius:
        10px;

    background:
        #f8fafc;

    color:
        var(--cs-text-muted);

    font-size:
        17px;

    cursor:
        pointer;
}


.assignment-modal-body {

    padding:
        18px;
}


.assignment-mode {

    display:
        grid;

    grid-template-columns:
        1fr 1fr;

    gap:
        8px;

    margin-bottom:
        18px;
}


.assignment-mode-option {

    position:
        relative;
}


.assignment-mode-option
input {

    position:
        absolute;

    opacity:
        0;

    pointer-events:
        none;
}


.assignment-mode-label {

    display:
        block;

    min-height:
        76px;

    padding:
        11px;

    border:
        1px solid #dfe5ee;

    border-radius:
        12px;

    background:
        #ffffff;

    cursor:
        pointer;
}


.assignment-mode-label
strong {

    display:
        block;

    color:
        #334155;

    font-size:
        12.5px;
}


.assignment-mode-label
span {

    display:
        block;

    margin-top:
        3px;

    color:
        #94a3b8;

    font-size:
        11px;

    line-height:
        1.4;
}


.assignment-mode-option
input:checked
+
.assignment-mode-label {

    border-color:
        var(--cs-brand-soft-2);

    background:
        var(--cs-brand-soft);

    box-shadow:
        0 0 0 2px
        rgba(
            37,
            99,
            235,
            .08
        );
}


.assignment-field {

    margin-bottom:
        14px;
}


.assignment-field:last-child {

    margin-bottom:
        0;
}


.assignment-field
label {

    display:
        block;

    margin-bottom:
        6px;

    color:
        #475569;

    font-size:
        12px;

    font-weight:
        800;
}


.assignment-field
select {

    width:
        100%;

    height:
        38px;

    padding:
        0 10px;

    border:
        1px solid #d3dbe8;

    border-radius:
        10px;

    outline:
        none;

    background:
        #ffffff;

    color:
        #334155;

    font-family:
        inherit;

    font-size:
        12.5px;
}


.assignment-field
select:focus {

    border-color:
        var(--cs-brand-soft-2);

    box-shadow:
        0 0 0 3px
        rgba(
            37,
            99,
            235,
            .08
        );
}


.assignment-field
textarea {

    width:
        100%;

    min-height:
        92px;

    padding:
        10px;

    resize:
        vertical;

    border:
        1px solid #d3dbe8;

    border-radius:
        10px;

    outline:
        none;

    background:
        #ffffff;

    color:
        #334155;

    font-family:
        inherit;

    font-size:
        12.5px;
}


.assignment-field
textarea:focus {

    border-color:
        var(--cs-brand-soft-2);

    box-shadow:
        0 0 0 3px
        rgba(
            37,
            99,
            235,
            .08
        );
}


.assignment-hint {

    margin-top:
        6px;

    color:
        #94a3b8;

    font-size:
        11px;

    line-height:
        1.4;
}


.assignment-auto-box {

    padding:
        11px;

    margin-top:
        12px;

    border:
        1px solid #dfe5ee;

    border-radius:
        12px;

    background:
        #f8fafc;
}


.assignment-auto-box-title {

    color:
        #334155;

    font-size:
        12px;

    font-weight:
        800;
}


.assignment-auto-box-text {

    margin-top:
        4px;

    color:
        var(--cs-text-muted);

    font-size:
        11px;

    line-height:
        1.5;
}


.assignment-modal-footer {

    display:
        flex;

    align-items:
        center;

    justify-content:
        flex-end;

    gap:
        8px;

    padding:
        13px 18px;

    border-top:
        1px solid #eef1f7;
}


.assignment-cancel,
.assignment-submit {

    height:
        34px;

    padding:
        0 13px;

    border-radius:
        10px;

    font-family:
        inherit;

    font-size:
        12.5px;

    font-weight:
        800;

    cursor:
        pointer;
}


.assignment-cancel {

    border:
        1px solid #d3dbe8;

    background:
        #ffffff;

    color:
        #475569;
}


.assignment-submit {

    border:
        0;

    background:
        var(--cs-brand);

    color:
        #ffffff;
}


.assignment-submit:hover {

    background:
        var(--cs-brand-strong);
}


.assignment-hidden {

    display:
        none !important;
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media (
    max-width: 1100px
) {

    .ticket-detail-grid {

        grid-template-columns:
            1fr;
    }


    .ticket-sidebar {

        display:
            grid;

        grid-template-columns:
            1fr 1fr;

        align-items:
            start;
    }
}


@media (
    max-width: 650px
) {

    .ticket-detail-top,
    .ticket-detail-heading-top {

        align-items:
            flex-start;

        flex-direction:
            column;
    }


    .ticket-detail-actions {

        width:
            100%;
    }


    .ticket-detail-button {

        flex:
            1;
    }


    .ticket-sidebar,
    .assignment-mode {

        grid-template-columns:
            1fr;
    }


    .ticket-source-row {

        grid-template-columns:
            1fr;
        gap:
            2px;
    }


    .ticket-detail-main .sla-metrics,
    .ticket-detail-main .sla-advanced {

        grid-template-columns:
            1fr;
    }


    .cs-kb-ticket-search {

        flex-direction:
            column;
        align-items:
            stretch;
    }


    .cs-kb-ticket-search .ticket-detail-button {

        width:
            100%;
    }


    .assignment-modal-backdrop {

        padding:
            10px;
    }


    .assignment-modal {

        max-height:
            calc(
                100vh - 20px
            );
    }
}


@container cs-page (max-width: 980px) {

    .ticket-detail-grid {
        grid-template-columns: 1fr;
    }

    .ticket-sidebar {
        display: grid;
        grid-template-columns: 1fr 1fr;
        align-items: start;
    }
}


@container cs-page (max-width: 640px) {

    .ticket-sidebar,
    .assignment-mode {
        grid-template-columns: 1fr;
    }

    .ticket-source-row {
        grid-template-columns: 1fr;
    }

    .ticket-detail-main .sla-metrics,
    .ticket-detail-main .sla-advanced {
        grid-template-columns: 1fr;
    }

    .cs-kb-ticket-search {
        flex-direction: column;
        align-items: stretch;
    }
}

</style>


<div class="ticket-detail-page">


    <!-- =====================================================
         FLASH MESSAGES
    ====================================================== -->

    <?php if (
        !empty(
            $customerSupportSuccess
        )
    ): ?>

        <div
            class="
                ticket-alert
                ticket-alert-success
            "
        >

            <span>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.6"/><path d="m8.2 12.4 2.6 2.6 5-5.5"/></svg>
            </span>

            <span>
                <?= esc(
                    $customerSupportSuccess
                ) ?>
            </span>

        </div>

    <?php endif; ?>


    <?php if (
        !empty(
            $customerSupportError
        )
    ): ?>

        <div
            class="
                ticket-alert
                ticket-alert-error
            "
        >

            <span>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="8.6"/><path d="M12 8.2v4.6M12 15.9h.01"/></svg>
            </span>

            <span>
                <?= esc(
                    $customerSupportError
                ) ?>
            </span>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         TOP ACTION BAR
    ====================================================== -->

    <div class="ticket-detail-top">


        <button
            type="button"
            class="ticket-detail-back"
            onclick="goBackToTickets()"
        >
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 6-6 6 6 6"/></svg>
            Back to Tickets
        </button>


        <div class="ticket-detail-actions">


            <?php if (
                (!$isAssigned && $canTicketAssign)
                || ($isAssigned && $canTicketReassign)
            ): ?>

                <button
                    type="button"
                    class="ticket-detail-button"
                    onclick="openAssignmentModal()"
                    <?= $lifecycleIsClosed
                        ? 'disabled'
                        : ''
                    ?>
                >

                    <?=
                        $isAssigned
                            ? 'Reassign'
                            : 'Assign'
                    ?>

                </button>

            <?php endif; ?>


            <?php if ($canEscalateTicket): ?>

                <button
                    type="button"
                    class="ticket-detail-button cs-escalate-ticket-btn"
                    onclick="openEscalateTicketModal()"
                    <?= $lifecycleIsClosed ? 'disabled' : '' ?>
                    <?= empty($escalationContext['can_escalate']) && $csTicketJson !== '' ? 'style="display:none"' : '' ?>
                >
                    Escalate Ticket
                </button>

            <?php endif; ?>


            <?php
                $applicableMacros = isset($applicableMacros) && is_array($applicableMacros)
                    ? $applicableMacros
                    : array();
                $canMacroApply = !empty($authorization['permissions']['macro.apply'])
                    || !empty($authorization['permissions']['__all__']);
            ?>
            <?php if ($canMacroApply && !empty($applicableMacros)): ?>
                <button
                    type="button"
                    class="ticket-detail-button"
                    onclick="document.getElementById('csMacroModal').style.display='flex'"
                    <?= !empty($lifecycleIsClosed) ? 'disabled' : '' ?>
                >
                    Apply Macro
                </button>
            <?php endif; ?>


            <?php
                $canFollow = !empty($authorization['permissions']['ticket.follow'])
                    || !empty($authorization['permissions']['ticket.view'])
                    || !empty($authorization['permissions']['__all__']);
            ?>
            <?php if ($canFollow): ?>
                <form method="post" action="<?= site_url('customer-support/tickets/' . rawurlencode((string) $ticketId) . (!empty($isFollowing) ? '/unfollow' : '/follow')) ?>" style="display:inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="ticket-detail-button">
                        <?= !empty($isFollowing) ? 'Unfollow Ticket' : 'Follow Ticket' ?>
                    </button>
                </form>
            <?php endif; ?>


            <?php if (
                $isAssigned
                && $canTicketUnassign
            ): ?>

                <button
                    type="button"
                    class="ticket-detail-button danger"
                    onclick="unassignCustomerSupportTicket()"
                    <?= $lifecycleIsClosed
                        ? 'disabled'
                        : ''
                    ?>
                >
                    Unassign
                </button>

            <?php endif; ?>


            <?php if ($canTicketChangeStatus): ?>
                <button
                    type="button"
                    class="ticket-detail-button"
                    onclick="openLifecycleModal('status')"
                    <?= empty($lifecycleAllowedTransitions)
                        ? 'disabled'
                        : ''
                    ?>
                >
                    Change Status
                </button>
            <?php endif; ?>


            <?php if ($lifecycleCanReopen): ?>

                <button
                    type="button"
                    class="ticket-detail-button"
                    onclick="openLifecycleModal('reopen')"
                >
                    Reopen
                </button>

            <?php endif; ?>


            <?php if ($lifecycleCanClose): ?>

                <button
                    type="button"
                    class="ticket-detail-button danger"
                    onclick="openLifecycleModal('close')"
                >
                    Close
                </button>

            <?php endif; ?>


            <?php if ($lifecycleCanResolve): ?>

                <button
                    type="button"
                    class="
                        ticket-detail-button
                        primary
                    "
                    onclick="openLifecycleModal('resolve')"
                >
                    Resolve
                </button>

            <?php endif; ?>


        </div>


    </div>


    <!-- =====================================================
         TICKET HEADER
    ====================================================== -->

    <section class="ticket-detail-heading">


        <div class="ticket-detail-heading-top">


            <div>


                <div class="ticket-number">

                    <?= esc(
                        $ticketId
                    ) ?>

                </div>


                <h1 class="ticket-detail-subject">

                    <?= esc(
                        $ticketSubject
                    ) ?>

                </h1>


            </div>


            <span
                class="
                    ticket-status
                    <?= esc(
                        $statusClass,
                        'attr'
                    ) ?>
                "
            >

                <?= esc(
                    $ticketStatus
                ) ?>

            </span>


        </div>


        <div class="ticket-detail-meta">


            <span class="ticket-meta-pill">

                <?= $ticketIsInternalRequester ? 'Requester:' : 'Customer:' ?>

                <strong>

                    <?= esc(
                        $ticketCustomer
                    ) ?>

                </strong>

            </span>


            <span class="ticket-meta-pill">

                Product:

                <strong>

                    <?= esc(
                        $ticketProduct
                    ) ?>

                </strong>

            </span>


            <span class="ticket-meta-pill">

                Priority:

                <strong>

                    <?= esc(
                        $ticketPriority
                    ) ?>

                </strong>

            </span>


            <span class="ticket-meta-pill">

                Source:

                <strong>

                    <?= esc(
                        $ticketSource
                    ) ?>

                </strong>

            </span>


        </div>


    </section>


    <!-- =====================================================
         MAIN GRID
    ====================================================== -->

    <div class="ticket-detail-grid">


        <div class="ticket-detail-main">


        <!-- =================================================
             SOURCE CONTEXT
        ================================================== -->

        <?php
        $ticketIntegrations = isset($ticketIntegrations) && is_array($ticketIntegrations)
            ? $ticketIntegrations
            : array();
        $employeeContext = array();
        if (!empty($ticketIntegrations[0]['context']) && is_array($ticketIntegrations[0]['context'])) {
            $employeeContext = $ticketIntegrations[0]['context'];
        }
        $ticketEmployeeName = isset($employeeContext['requester_name']) ? trim((string) $employeeContext['requester_name']) : '';
        if ($ticketEmployeeName === '') {
            $ticketEmployeeName = $ticketCustomer;
        }
        $ticketEmployeeEmail = isset($employeeContext['requester_email']) ? trim((string) $employeeContext['requester_email']) : '';
        if ($ticketEmployeeEmail === '') {
            $ticketEmployeeEmail = trim((string) $getTicketValue('customer_email', ''));
        }
        $ticketEmployeeUserId = isset($employeeContext['requester_factor_user_id'])
            ? (int) $employeeContext['requester_factor_user_id']
            : (int) $getTicketValue('requester_factor_user_id', 0);
        $ticketFactorBrandId = (int) $getTicketValue('factor_brand_id', 0);
        if ($ticketFactorBrandId <= 0 && isset($employeeContext['factor_brand_id'])) {
            $ticketFactorBrandId = (int) $employeeContext['factor_brand_id'];
        }
        $ticketCustomerBranchId = (int) $getTicketValue('customer_branch_id', 0);
        $storedBranchName = isset($employeeContext['customer_branch_name']) ? trim((string) $employeeContext['customer_branch_name']) : '';
        $ticketBranchLabel = 'Not specified';
        if ($storedBranchName !== '') {
            $ticketBranchLabel = $storedBranchName;
        } elseif (!empty($ticketIntegrations) && $ticketCustomerBranchId > 0) {
            $ticketBranchLabel = 'Branch ' . $ticketCustomerBranchId;
        } elseif (empty($ticketIntegrations) && $ticketCustomerBranchId > 0) {
            try {
                $customerBranch = (new \App\Services\CustomerSupport\CustomerBranchResolver())->findById($ticketCustomerBranchId);
                if (is_array($customerBranch) && trim((string) (isset($customerBranch['name']) ? $customerBranch['name'] : '')) !== '') {
                    $ticketBranchLabel = trim((string) $customerBranch['name']);
                }
            } catch (\Throwable $branchError) {
                $ticketBranchLabel = 'Not specified';
            }
        }
        $ticketRequesterType = $ticketIsInternalRequester
            ? 'Internal E-Factor user'
            : ($ticketEmployeeUserId > 0 ? 'Customer employee' : 'Customer');
        $ticketAwaitingAssignment = strcasecmp($currentTeam, 'Unassigned') !== 0 && !$isAssigned;
        if (!empty($ticketIntegrations)):
        ?>
        <section class="ticket-source-panel">
            <div class="ticket-section-header">
                <h2 class="ticket-section-title">Source Context</h2>
            </div>
            <div class="ticket-source-body">
            <?php foreach ($ticketIntegrations as $integration): ?>
                <div class="ticket-source-item">
                    <div class="ticket-source-row">
                        <span class="ticket-source-label">Product</span>
                        <span class="ticket-source-value"><?= esc($ticketProduct) ?></span>
                    </div>
                    <div class="ticket-source-row">
                        <span class="ticket-source-label">Module</span>
                        <span class="ticket-source-value"><?= esc(isset($integration['source_module']) ? $integration['source_module'] : '') ?></span>
                    </div>
                    <?php if (!empty($integration['record_type'])): ?>
                        <div class="ticket-source-row">
                            <span class="ticket-source-label">Record</span>
                            <span class="ticket-source-value"><?= esc($integration['record_type']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($integration['record_reference']) || !empty($integration['record_id'])): ?>
                        <div class="ticket-source-row">
                            <span class="ticket-source-label">Reference</span>
                            <span class="ticket-source-value"><?= esc(!empty($integration['record_reference']) ? $integration['record_reference'] : $integration['record_id']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php
                    $contextPairs = isset($integration['context']) && is_array($integration['context'])
                        ? $integration['context']
                        : array();
                    $hiddenContext = array('requester_factor_user_id', 'requester_name', 'requester_email', 'factor_brand_id', 'customer_branch_id', 'customer_branch_name');
                    if (!empty($contextPairs)):
                    ?>
                        <?php foreach ($contextPairs as $contextKey => $contextValue): ?>
                            <?php if (in_array((string) $contextKey, $hiddenContext, true)) { continue; } ?>
                            <div class="ticket-source-row">
                                <span class="ticket-source-label"><?= esc((string) $contextKey) ?></span>
                                <span class="ticket-source-value"><?= esc(is_scalar($contextValue) ? (string) $contextValue : json_encode($contextValue)) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="ticket-source-row">
                        <span class="ticket-source-label">Created</span>
                        <span class="ticket-source-value"><?= esc($ticketCreated) ?></span>
                    </div>
                    <?php if (!empty($integration['deep_link'])): ?>
                        <a class="ticket-source-link" href="<?= esc($integration['deep_link'], 'attr') ?>">Open in <?= esc(isset($integration['source_module']) ? $integration['source_module'] : 'module') ?></a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>


        <section class="ticket-conversation" id="cs-ticket-conversation">


            <div class="ticket-section-header">


                <h2 class="ticket-section-title">
                    Conversation
                </h2>


                <span class="ticket-section-count">

                    <?= count(
                        $conversation
                    ) ?>

                </span>


            </div>


            <div class="ticket-conversation-body">


                <?php if (
                    empty(
                        $conversation
                    )
                ): ?>


                    <div class="ticket-empty-block">


                        <div class="ticket-empty-title">

                            No conversation yet

                        </div>


                        <div class="ticket-empty-text">

                            The initial customer message and
                            future replies will appear here.

                        </div>


                    </div>


                <?php else: ?>


                    <?php foreach (
                        $conversation
                        as $message
                    ): ?>


                        <?php

                        $messageType =
                            isset(
                                $message['type']
                            )
                                ? (string)
                                    $message['type']
                                : 'customer';


                        $messageName =
                            isset(
                                $message['name']
                            )
                                ? (string)
                                    $message['name']
                                : 'Unknown';


                        $messageTime =
                            isset(
                                $message['time']
                            )
                                ? (string)
                                    $message['time']
                                : '';


                        $messageText =
                            isset(
                                $message['message']
                            )
                                ? (string)
                                    $message['message']
                                : '';


                        $messageAttachments =
                            isset(
                                $message['attachments']
                            )
                            &&
                            is_array(
                                $message['attachments']
                            )
                                ? $message['attachments']
                                : array();


                        $messageInitials =
                            'CS';


                        $messageParts =
                            preg_split(
                                '/\s+/',
                                trim(
                                    $messageName
                                )
                            );


                        if (
                            !empty(
                                $messageParts[0]
                            )
                        ) {

                            $messageInitials =
                                strtoupper(
                                    substr(
                                        $messageParts[0],
                                        0,
                                        1
                                    )
                                );


                            if (
                                !empty(
                                    $messageParts[1]
                                )
                            ) {

                                $messageInitials .=
                                    strtoupper(
                                        substr(
                                            $messageParts[1],
                                            0,
                                            1
                                        )
                                    );
                            }
                        }

                        ?>


                        <div
                            class="
                                message
                                <?= esc(
                                    $messageType,
                                    'attr'
                                ) ?>
                            "
                        >


                            <div class="message-avatar">

                                <?= esc(
                                    substr(
                                        $messageInitials,
                                        0,
                                        2
                                    )
                                ) ?>

                            </div>


                            <div class="message-content">


                                <div class="message-header">


                                    <span class="message-name">

                                        <?= esc(
                                            $messageName
                                        ) ?>

                                    </span>


                                    <span class="message-time">

                                        <?= esc(
                                            $messageTime
                                        ) ?>

                                    </span>


                                </div>


                                <?php if (
                                    trim(
                                        $messageText
                                    ) !== ''
                                ): ?>


                                    <div class="message-bubble">

                                        <?= esc(
                                            $messageText
                                        ) ?>

                                    </div>


                                <?php endif; ?>


                                <?php if (
                                    !empty(
                                        $messageAttachments
                                    )
                                ): ?>


                                    <div class="message-attachments">


                                        <?php foreach (
                                            $messageAttachments
                                            as $attachment
                                        ): ?>


                                            <?php

                                            $attachmentName =
                                                isset(
                                                    $attachment['name']
                                                )
                                                    ? (string)
                                                        $attachment['name']
                                                    : 'Attachment';


                                            $attachmentMime =
                                                isset(
                                                    $attachment['mime_type']
                                                )
                                                    ? (string)
                                                        $attachment['mime_type']
                                                    : '';


                                            $attachmentSize =
                                                isset(
                                                    $attachment[
                                                        'file_size_label'
                                                    ]
                                                )
                                                    ? (string)
                                                        $attachment[
                                                            'file_size_label'
                                                        ]
                                                    : '';


                                            $attachmentIsImage =
                                                !empty(
                                                    $attachment[
                                                        'is_image'
                                                    ]
                                                );


                                            $attachmentViewUrl =
                                                isset(
                                                    $attachment[
                                                        'view_url'
                                                    ]
                                                )
                                                    ? (string)
                                                        $attachment[
                                                            'view_url'
                                                        ]
                                                    : '#';


                                            $attachmentDownloadUrl =
                                                isset(
                                                    $attachment[
                                                        'download_url'
                                                    ]
                                                )
                                                    ? (string)
                                                        $attachment[
                                                            'download_url'
                                                        ]
                                                    : '#';

                                            ?>


                                            <div class="message-attachment">


                                                <?php if (
                                                    $attachmentIsImage
                                                ): ?>


                                                    <a
                                                        href="<?= esc(
                                                            $attachmentViewUrl,
                                                            'attr'
                                                        ) ?>"
                                                        target="_blank"
                                                        rel="noopener"
                                                    >

                                                        <img
                                                            class="message-attachment-preview"
                                                            src="<?= esc(
                                                                $attachmentViewUrl,
                                                                'attr'
                                                            ) ?>"
                                                            alt="<?= esc(
                                                                $attachmentName,
                                                                'attr'
                                                            ) ?>"
                                                            loading="lazy"
                                                        >

                                                    </a>


                                                <?php endif; ?>


                                                <div class="message-attachment-body">


                                                    <div class="message-attachment-name">

                                                        <?= esc(
                                                            $attachmentName
                                                        ) ?>

                                                    </div>


                                                    <div class="message-attachment-meta">

                                                        <?= esc(
                                                            $attachmentSize
                                                        ) ?>

                                                        <?php if (
                                                            $attachmentMime
                                                                !== ''
                                                        ): ?>

                                                            ·

                                                            <?= esc(
                                                                $attachmentMime
                                                            ) ?>

                                                        <?php endif; ?>

                                                    </div>


                                                    <div class="message-attachment-actions">


                                                        <a
                                                            class="message-attachment-link"
                                                            href="<?= esc(
                                                                $attachmentViewUrl,
                                                                'attr'
                                                            ) ?>"
                                                            target="_blank"
                                                            rel="noopener"
                                                        >
                                                            View
                                                        </a>


                                                        <a
                                                            class="message-attachment-link"
                                                            href="<?= esc(
                                                                $attachmentDownloadUrl,
                                                                'attr'
                                                            ) ?>"
                                                        >
                                                            Download
                                                        </a>


                                                    </div>


                                                </div>


                                            </div>


                                        <?php endforeach; ?>


                                    </div>


                                <?php endif; ?>


                            </div>


                        </div>


                    <?php endforeach; ?>


                <?php endif; ?>


            </div>


            <?php
            $kbCanUse = !empty($kbCanUse);
            $kbSuggestions = isset($kbSuggestions) && is_array($kbSuggestions) ? $kbSuggestions : array();
            $kbTicketNumber = isset($ticket['id']) ? (string) $ticket['id'] : (string) $ticketId;
            $kbCanReply = !empty($canTicketReply) && empty($lifecycleIsClosed);
            ?>
            <?php if ($kbCanUse): ?>
            <div class="cs-kb-ticket-panel" id="csKbTicketPanel">
                <h3>Suggested articles</h3>
                <div class="cs-kb-ticket-search">
                    <input type="search" id="csKbTicketQuery" placeholder="Search Knowledge Base" maxlength="200">
                    <button class="ticket-detail-button" type="button" id="csKbTicketSearchBtn">Search</button>
                </div>
                <div id="csKbTicketResults">
                    <?php if (empty($kbSuggestions)): ?>
                        <div class="cs-kb-ticket-item"><small>No matching published articles yet.</small></div>
                    <?php else: foreach ($kbSuggestions as $kbRow): ?>
                        <div class="cs-kb-ticket-item" data-article-id="<?= (int) $kbRow['id'] ?>">
                            <strong><?= esc($kbRow['title']) ?></strong>
                            <small>
                                <?= esc(isset($kbRow['category_name']) ? $kbRow['category_name'] : '') ?>
                                <?php if (!empty($kbRow['is_internal'])): ?> · Internal<?php endif; ?>
                            </small>
                            <div class="cs-kb-ticket-actions">
                                <a class="ticket-detail-button" href="<?= esc(site_url('customer-support/knowledge/articles/' . (int) $kbRow['id'] . '/preview?ticket=' . rawurlencode($kbTicketNumber)), 'attr') ?>" target="_blank" rel="noopener">Preview</a>
                                <?php if ($kbCanReply && !empty($kbRow['can_share'])): ?>
                                    <button class="ticket-detail-button" type="button" data-kb-insert="link" data-article-id="<?= (int) $kbRow['id'] ?>">Insert link</button>
                                    <button class="ticket-detail-button" type="button" data-kb-insert="content" data-article-id="<?= (int) $kbRow['id'] ?>">Insert content</button>
                                <?php elseif ($kbCanReply): ?>
                                    <small><?= esc(isset($kbRow['share_blocked_reason']) ? $kbRow['share_blocked_reason'] : 'Cannot insert into a public reply.') ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- =================================================
                 COMPOSER
            ================================================== -->

            <?php if ($lifecycleIsClosed): ?>

                <div class="ticket-readonly-composer">

                    <div class="ticket-readonly-title">
                        Closed ticket
                    </div>

                    <div class="ticket-readonly-text">
                        This ticket is read-only. Reopen it before adding a reply,
                        Internal Note or attachment.
                    </div>

                </div>

            <?php elseif (
                !$canTicketReply
                && !$canTicketInternalNote
            ): ?>

                <div class="ticket-readonly-composer">
                    <div class="ticket-readonly-title">
                        Conversation is read-only
                    </div>
                    <div class="ticket-readonly-text">
                        Your current Customer Support role does not allow replies or internal notes.
                    </div>
                </div>

            <?php else: ?>

           <form
    id="ticketMessageForm"
    class="ticket-composer"
    method="post"
    enctype="multipart/form-data"
    action="<?= esc(
        site_url(
            'customer-support/tickets/'
            . rawurlencode(
                $ticketId
            )
            . (
                $initialComposerMode === 'internal'
                    ? '/internal-note'
                    : '/reply'
            )
        ),
        'attr'
    ) ?>"
    onsubmit="return validateTicketMessageForm();"
>

    <?= csrf_field() ?>


    <div class="composer-tabs">

        <?php if ($canTicketReply): ?>
            <button
                type="button"
                class="composer-tab <?= $initialComposerMode === 'reply' ? 'active' : '' ?>"
                id="replyComposerTab"
                onclick="
                    setComposerMode(
                        'reply',
                        this
                    )
                "
            >
                Reply
            </button>
        <?php endif; ?>


        <?php if ($canTicketInternalNote): ?>
            <button
                type="button"
                class="composer-tab <?= $initialComposerMode === 'internal' ? 'active' : '' ?>"
                id="internalComposerTab"
                onclick="
                    setComposerMode(
                        'internal',
                        this
                    )
                "
            >
                Internal Note
            </button>
        <?php endif; ?>

    </div>


    <textarea
        id="ticketReply"
        name="message"
        class="composer-input"
        placeholder="<?= $initialComposerMode === 'internal' ? 'Write an internal note... Use @ to mention a teammate.' : 'Write a reply...' ?>"
        onkeyup="csMentionSuggest(this)"
    ></textarea>
    <div id="csMentionBox" class="cs-mention-box" hidden></div>
    <p class="cs-mention-help">Internal Notes only: type @name then pick a person. Mentions insert a stable @{id} and never run on customer replies.</p>


    <input
        type="file"
        id="ticketAttachments"
        name="attachments[]"
        class="composer-file-input"
        accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.csv,image/jpeg,image/png,image/webp,image/gif,application/pdf,text/plain,text/csv"
        multiple
        <?= $canTicketAttach ? '' : 'disabled' ?>
        onchange="handleTicketAttachmentSelection(this)"
    >


    <div
        id="ticketAttachmentList"
        class="composer-attachments"
        aria-live="polite"
    ></div>


    <div class="composer-footer">

        <?php if ($canTicketAttach): ?>
            <button
                type="button"
                class="attach-button"
                onclick="openTicketAttachmentPicker()"
            >
                + Attach file
            </button>
        <?php endif; ?>


        <button
            type="submit"
            class="send-button"
            id="ticketSendButton"
        >
            <?= $initialComposerMode === 'internal' ? 'Add Note' : 'Send Reply' ?>
        </button>

    </div>

</form>

            <?php endif; ?>


        </section>


                    <!-- =================================================
                 SLA
            ================================================== -->

            <section class="ticket-side-panel" id="cs-ticket-sla">


                <div class="ticket-section-header">

                    <h2 class="ticket-section-title">
                        SLA
                    </h2>

                </div>


                <div class="ticket-side-body">


                    <div
                        class="sla-box <?= esc(
                            $slaStatusClass,
                            'attr'
                        ) ?>"
                    >

                        <div class="sla-label">
                            <?= esc($slaStatus) ?>
                        </div>

                        <?php if ($slaConfigured && $slaPolicyName !== ''): ?>
                            <div class="sla-policy">
                                <?= esc(
                                    !empty($slaAdvanced['policy_name'])
                                        ? $slaAdvanced['policy_name']
                                        : $slaPolicyName
                                ) ?>
                                ·
                                <?= esc(
                                    !empty($slaAdvanced)
                                        ? $slaAdvanced['calendar_label']
                                        : '24×7'
                                ) ?>
                            </div>
                        <?php endif; ?>

                        <div class="sla-time">
                            <?= esc(
                                isset($sla['remaining'])
                                    ? $sla['remaining']
                                    : '-'
                            ) ?>
                        </div>

                        <?php if ($slaConfigured): ?>
                            <div class="sla-metrics">

                                <div class="sla-metric">
                                    <span class="sla-metric-label">
                                        First response
                                    </span>
                                    <span class="sla-metric-value">
                                        <?php if (!empty($slaFirstResponse['at'])): ?>
                                            <?= !empty($slaFirstResponse['breached'])
                                                ? 'Breached'
                                                : 'Met'
                                            ?>
                                        <?php else: ?>
                                            <?= esc(
                                                isset($slaFirstResponse['due_at'])
                                                    ? $formatHistoryTime($slaFirstResponse['due_at'])
                                                    : '-'
                                            ) ?>
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <div class="sla-metric">
                                    <span class="sla-metric-label">
                                        Resolution
                                    </span>
                                    <span class="sla-metric-value">
                                        <?php if (!empty($slaResolution['at'])): ?>
                                            <?= !empty($slaResolution['breached'])
                                                ? 'Breached'
                                                : 'Met'
                                            ?>
                                        <?php else: ?>
                                            <?= esc(
                                                isset($slaResolution['due_at'])
                                                    ? $formatHistoryTime($slaResolution['due_at'])
                                                    : '-'
                                            ) ?>
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <div class="sla-metric">
                                    <span class="sla-metric-label">
                                        Escalation
                                    </span>
                                    <span class="sla-metric-value">
                                        <?= !empty($slaEscalation['reached'])
                                            ? 'Threshold reached'
                                            : esc(
                                                isset($slaEscalation['due_at'])
                                                    ? $formatHistoryTime($slaEscalation['due_at'])
                                                    : '-'
                                            )
                                        ?>
                                    </span>
                                </div>

                            </div>
                        <?php endif; ?>

                        <?php if (!empty($slaAdvanced)): ?>
                            <div class="sla-advanced">

                                <?php
                                $advancedBlocks = array();

                                foreach (array(
                                    'First response' => 'first_response',
                                    'Next response' => 'next_response',
                                    'Resolution' => 'resolution'
                                ) as $advancedLabel => $advancedKey) {
                                    $advancedBlocks[$advancedLabel] =
                                        isset($slaAdvanced[$advancedKey])
                                        && is_array($slaAdvanced[$advancedKey])
                                            ? $slaAdvanced[$advancedKey]
                                            : array();
                                }
                                ?>

                                <?php foreach ($advancedBlocks as $advancedLabel => $advancedBlock): ?>
                                    <?php
                                    $advancedState = isset($advancedBlock['state'])
                                        ? (string) $advancedBlock['state']
                                        : 'PENDING';

                                    $advancedStateClass = '';

                                    if ($advancedState === 'MET') {
                                        $advancedStateClass = 'is-good';
                                    } elseif ($advancedState === 'BREACHED') {
                                        $advancedStateClass = 'is-bad';
                                    } elseif ($advancedState === 'MET_LATE') {
                                        $advancedStateClass = 'is-warn';
                                    } elseif (
                                        $advancedState === 'RUNNING'
                                        && isset($advancedBlock['remaining_minutes'])
                                        && $advancedBlock['remaining_minutes'] !== null
                                        && (int) $advancedBlock['remaining_minutes'] < 0
                                    ) {
                                        $advancedStateClass = 'is-bad';
                                    }
                                    ?>
                                    <div class="sla-advanced-row">
                                        <div class="sla-advanced-head">
                                            <span class="sla-advanced-name">
                                                <?= esc($advancedLabel) ?>
                                            </span>
                                            <span
                                                class="sla-advanced-state <?= esc($advancedStateClass, 'attr') ?>"
                                            >
                                                <?= esc(
                                                    isset($advancedBlock['state_label'])
                                                        ? $advancedBlock['state_label']
                                                        : $advancedState
                                                ) ?>
                                            </span>
                                        </div>
                                        <div class="sla-advanced-detail">
                                            <?= esc($slaAdvancedLine($advancedBlock)) ?>
                                        </div>
                                        <?php if (!empty($advancedBlock['due_at']) && empty($advancedBlock['completed_at'])): ?>
                                            <div class="sla-metric-label">
                                                Due <?= esc($formatHistoryTime($advancedBlock['due_at'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>

                                <?php if (!empty($slaAdvanced['paused'])): ?>
                                    <div class="sla-advanced-note">
                                        Paused<?php
                                        if (!empty($slaAdvanced['pause_status'])) {
                                            echo ' on ' . esc($slaAdvanced['pause_status']);
                                        }

                                        if (!empty($slaAdvanced['pause_started_at'])) {
                                            echo ' since ' . esc(
                                                $formatHistoryTime($slaAdvanced['pause_started_at'])
                                            );
                                        }
                                        ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($slaAdvanced['pause_working_minutes'])): ?>
                                    <div class="sla-metric-label">
                                        Total paused working time
                                        <?= esc(
                                            $slaFormatWorkingMinutes(
                                                $slaAdvanced['pause_working_minutes']
                                            )
                                        ) ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($canSlaManage): ?>
                                    <div class="sla-advanced-actions">
                                        <form
                                            method="post"
                                            action="<?= site_url(
                                                'customer-support/tickets/'
                                                . rawurlencode(
                                                    isset($ticket['id'])
                                                        ? $ticket['id']
                                                        : $ticketId
                                                )
                                                . '/sla/recalculate'
                                            ) ?>"
                                            onsubmit="return confirm('Recalculate SLA deadlines for this ticket using the currently matching policy?')"
                                        >
                                            <?= csrf_field() ?>
                                            <button class="sla-advanced-btn" type="submit">
                                                Recalculate SLA
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>

                            </div>
                        <?php endif; ?>

                    </div>


                </div>


            </section>


                    <!-- =================================================
                 ACTIVITY
            ================================================== -->

            <section class="ticket-side-panel">


                <div class="ticket-section-header">


                    <h2 class="ticket-section-title">
                        Activity
                    </h2>


                    <span class="ticket-section-count" id="csTicketActivityCount">

                        <?= count(
                            $activity
                        ) ?>

                    </span>


                </div>


                <div class="ticket-side-body" id="csTicketActivityBody">


                    <?php if (
                        empty(
                            $activity
                        )
                    ): ?>


                        <div class="ticket-empty-block">


                            <div class="ticket-empty-title">

                                No activity yet

                            </div>


                            <div class="ticket-empty-text">

                                Ticket lifecycle activity
                                will appear here.

                            </div>


                        </div>


                    <?php else: ?>


                        <?php foreach (
                            $activity
                            as $event
                        ): ?>


                            <div class="activity-item">


                                <span class="activity-dot">
                                </span>


                                <div class="activity-event">

                                    <?= esc(
                                        isset(
                                            $event['event']
                                        )
                                            ? $event['event']
                                            : 'Activity'
                                    ) ?>

                                </div>


                                <div class="activity-description">

                                    <?= esc(
                                        isset(
                                            $event[
                                                'description'
                                            ]
                                        )
                                            ? $event[
                                                'description'
                                            ]
                                            : ''
                                    ) ?>

                                </div>


                                <div class="activity-time">

                                    <?= esc(
                                        isset(
                                            $event['time']
                                        )
                                            ? $event['time']
                                            : ''
                                    ) ?>

                                </div>


                            </div>


                        <?php endforeach; ?>


                    <?php endif; ?>


                </div>


            </section>


        </div>


        <!-- =================================================
             RIGHT SIDEBAR
        ================================================== -->

        <aside class="ticket-sidebar">


            <!-- =================================================
                 TICKET DETAILS
            ================================================== -->

            <section class="ticket-side-panel">


                <div class="ticket-section-header">

                    <h2 class="ticket-section-title">
                        Ticket Details
                    </h2>

                </div>


                <div class="ticket-side-body">


                    <div class="detail-row">

                        <span class="detail-label">
                            <?= $ticketIsInternalRequester ? 'Requester' : 'Employee' ?>
                        </span>

                        <span class="detail-value">
                            <?= esc($ticketEmployeeName) ?>
                        </span>

                    </div>

                    <div class="detail-row">
                        <span class="detail-label">Requester type</span>
                        <span class="detail-value"><?= esc($ticketRequesterType) ?></span>
                    </div>

                    <?php if ($ticketEmployeeUserId > 0): ?>
                    <div class="detail-row">
                        <span class="detail-label">E-Factor user</span>
                        <span class="detail-value"><?= (int) $ticketEmployeeUserId ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($ticketEmployeeEmail !== ''): ?>
                    <div class="detail-row">
                        <span class="detail-label">Email</span>
                        <span class="detail-value"><?= esc($ticketEmployeeEmail) ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($ticketIsInternalRequester): ?>
                    <div class="detail-row">
                        <span class="detail-label">Type</span>
                        <span class="detail-value">Internal E-Factor User</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Channel</span>
                        <span class="detail-value"><?= esc((string) $getTicketValue('source', 'API')) ?></span>
                    </div>
                    <?php endif; ?>


                    <div class="detail-row">

                        <span class="detail-label">
                            Company
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $ticketCompany
                            ) ?>
                        </span>

                    </div>

                    <?php if (!$ticketIsInternalRequester): ?>
                    <div class="detail-row">
                        <span class="detail-label">Factor brand</span>
                        <span class="detail-value"><?= $ticketFactorBrandId > 0 ? (int) $ticketFactorBrandId : 'Not specified' ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Customer branch</span>
                        <span class="detail-value"><?= esc($ticketBranchLabel) ?></span>
                    </div>
                    <?php endif; ?>


                    <div class="detail-row">

                        <span class="detail-label">
                            Product
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $ticketProduct
                            ) ?>
                        </span>

                    </div>


                    <div class="detail-row">

                        <span class="detail-label">
                            Team
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $currentTeam
                            ) ?>
                        </span>

                    </div>


                    <div class="detail-row">

                        <span class="detail-label">
                            Agent
                        </span>

                        <span class="detail-value">
                            <?= esc($ticketAwaitingAssignment ? 'Awaiting assignment' : $currentAgent) ?>
                        </span>

                    </div>


                    <div class="detail-row">

                        <span class="detail-label">
                            Status
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $ticketStatus
                            ) ?>
                        </span>

                    </div>


                    <div class="detail-row">

                        <span class="detail-label">
                            Priority
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $ticketPriority
                            ) ?>
                        </span>

                    </div>


                    <div class="detail-row">

                        <span class="detail-label">
                            Source
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $ticketSource
                            ) ?>
                        </span>

                    </div>


                    <div class="detail-row">

                        <span class="detail-label">
                            Created
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $ticketCreated
                            ) ?>
                        </span>

                    </div>


                    <div class="detail-row">

                        <span class="detail-label">
                            Updated
                        </span>

                        <span class="detail-value">
                            <?= esc(
                                $ticketUpdated
                            ) ?>
                        </span>

                    </div>


                    <?php if ($ticketResolved !== ''): ?>

                        <div class="detail-row">

                            <span class="detail-label">
                                Resolved
                            </span>

                            <span class="detail-value">
                                <?= esc($ticketResolved) ?>
                            </span>

                        </div>

                    <?php endif; ?>


                    <?php if ($ticketClosed !== ''): ?>

                        <div class="detail-row">

                            <span class="detail-label">
                                Closed
                            </span>

                            <span class="detail-value">
                                <?= esc($ticketClosed) ?>
                            </span>

                        </div>

                    <?php endif; ?>


                </div>


            </section>


            <?php
            $csatTicket = isset($csatTicket) && is_array($csatTicket) ? $csatTicket : null;
            $csatSurvey = $csatTicket && isset($csatTicket['survey']) ? $csatTicket['survey'] : null;
            $csatResponse = $csatTicket && isset($csatTicket['response']) ? $csatTicket['response'] : null;
            $csatStatusRaw = $csatSurvey && isset($csatSurvey['status'])
                ? strtoupper(trim((string) $csatSurvey['status']))
                : '';
            $csatStatusLabels = array(
                'SCHEDULED' => 'Scheduled',
                'SENT' => 'Sent',
                'SUBMITTED' => 'Submitted',
                'EXPIRED' => 'Expired',
                'CANCELLED' => 'Cancelled'
            );
            $csatStatusLabel = isset($csatStatusLabels[$csatStatusRaw])
                ? $csatStatusLabels[$csatStatusRaw]
                : ($csatStatusRaw !== '' ? ucwords(strtolower(str_replace('_', ' ', $csatStatusRaw))) : '—');
            $csatStatusClass = $csatStatusRaw !== ''
                ? 'is-' . strtolower($csatStatusRaw)
                : '';
            $csatClassRaw = ($csatResponse && isset($csatResponse['classification']))
                ? strtoupper(trim((string) $csatResponse['classification']))
                : '';
            $csatClassLabels = array(
                'HAPPY' => 'Happy',
                'NEUTRAL' => 'Neutral',
                'UNHAPPY' => 'Unhappy'
            );
            $csatClassLabel = isset($csatClassLabels[$csatClassRaw])
                ? $csatClassLabels[$csatClassRaw]
                : '';
            $csatRating = ($csatResponse && isset($csatResponse['rating']))
                ? (int) $csatResponse['rating']
                : 0;
            ?>
            <?php if ($csatSurvey): ?>
            <section class="ticket-side-panel csat-ticket-panel">
                <div class="ticket-section-header">
                    <h2 class="ticket-section-title">Customer Satisfaction</h2>
                </div>
                <div class="ticket-side-body">
                    <div class="csat-field">
                        <span class="csat-field-label">Status</span>
                        <span class="csat-field-value">
                            <span class="csat-status-pill <?= esc($csatStatusClass, 'attr') ?>"><?= esc($csatStatusLabel) ?></span>
                        </span>
                    </div>
                    <?php if ($csatResponse && $csatRating > 0): ?>
                        <div class="csat-field">
                            <span class="csat-field-label">Rating</span>
                            <span class="csat-field-value csat-rating">
                                <?= str_repeat('★', max(0, min(5, $csatRating))) . str_repeat('☆', max(0, 5 - min(5, $csatRating))) ?>
                                <?= $csatRating ?> / 5<?php if ($csatClassLabel !== ''): ?> — <?= esc($csatClassLabel) ?><?php endif; ?>
                            </span>
                        </div>
                        <?php if (!empty($csatResponse['comment'])): ?>
                            <div class="csat-field">
                                <span class="csat-field-label">Comment</span>
                                <span class="csat-field-value csat-comment"><?= nl2br(esc($csatResponse['comment'])) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="csat-field">
                            <span class="csat-field-label">Submitted</span>
                            <span class="csat-field-value"><?= esc(isset($csatResponse['submitted_at']) ? $csatResponse['submitted_at'] : '—') ?></span>
                        </div>
                    <?php else: ?>
                        <div class="csat-field">
                            <span class="csat-field-label">Response</span>
                            <span class="csat-field-value">Awaiting customer rating</span>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
            <?php endif; ?>


            <!-- =================================================
                 ASSIGNMENT
            ================================================== -->

            <section class="ticket-side-panel" id="cs-ticket-assignment">


                <div class="ticket-section-header">

                    <h2 class="ticket-section-title">
                        Assignment
                    </h2>

                </div>


                <div class="ticket-side-body">


                    <div class="assignment-summary">


                        <div class="assignment-summary-main">


                            <div class="assignment-avatar">

                                <?= esc(
                                    substr(
                                        $agentInitials,
                                        0,
                                        2
                                    )
                                ) ?>

                            </div>


                            <div class="assignment-summary-copy">


                                <div class="assignment-summary-name">

                                    <?= esc(
                                        $currentAgent
                                    ) ?>

                                </div>


                                <div class="assignment-summary-team">

                                    <?= esc(
                                        $currentTeam
                                    ) ?>

                                </div>


                            </div>


                        </div>


                        <?php if (
                            !empty(
                                $assignment
                            )
                        ): ?>


                            <div class="assignment-meta">


                                <span class="assignment-type">

                                    <?= esc(
                                        isset(
                                            $assignment[
                                                'assignment_type'
                                            ]
                                        )
                                            ? $assignment[
                                                'assignment_type'
                                            ]
                                            : 'Assigned'
                                    ) ?>

                                </span>


                                <?php if (
                                    !empty(
                                        $assignment[
                                            'assignment_rule'
                                        ]
                                    )
                                ): ?>


                                    <span class="assignment-type">

                                        <?= esc(
                                            $assignment[
                                                'assignment_rule'
                                            ]
                                        ) ?>

                                    </span>


                                <?php endif; ?>


                            </div>


                        <?php endif; ?>


                        <?php if (
                            (!$isAssigned && $canTicketAssign)
                            || ($isAssigned && $canTicketReassign)
                        ): ?>

                            <button
                                type="button"
                                class="assignment-action"
                                onclick="
                                    openAssignmentModal()
                                "
                                <?= $lifecycleIsClosed
                                    ? 'disabled'
                                    : ''
                                ?>
                            >

                                <?=
                                    $isAssigned
                                        ? 'Change Assignment'
                                        : 'Assign Ticket'
                                ?>

                            </button>

                        <?php endif; ?>


                        <?php if ($canEscalateTicket): ?>

                            <button
                                type="button"
                                class="assignment-action cs-escalate-ticket-btn"
                                onclick="openEscalateTicketModal()"
                                <?= $lifecycleIsClosed ? 'disabled' : '' ?>
                                <?= empty($escalationContext['can_escalate']) && $csTicketJson !== '' ? 'style="display:none"' : '' ?>
                            >
                                Escalate Ticket
                            </button>

                        <?php endif; ?>


                        <?php if (
                            $isAssigned
                            && $canTicketUnassign
                        ): ?>

                            <button
                                type="button"
                                class="assignment-action danger"
                                onclick="unassignCustomerSupportTicket()"
                                <?= $lifecycleIsClosed
                                    ? 'disabled'
                                    : ''
                                ?>
                            >
                                Unassign Ticket
                            </button>

                        <?php endif; ?>


                    </div>


                </div>


            </section>


            <!-- =================================================
                 ASSIGNMENT HISTORY
            ================================================== -->

            <section class="ticket-side-panel">


                <div class="ticket-section-header">


                    <h2 class="ticket-section-title">
                        Assignment History
                    </h2>


                    <span class="ticket-section-count">

                        <?= count(
                            $assignmentHistory
                        ) ?>

                    </span>


                </div>


                <div class="ticket-side-body">


                    <?php if (
                        empty(
                            $assignmentHistory
                        )
                    ): ?>


                        <div class="ticket-empty-block">


                            <div class="ticket-empty-title">

                                No assignment changes

                            </div>


                            <div class="ticket-empty-text">

                                Assignment and reassignment
                                events will appear here.

                            </div>


                        </div>


                    <?php else: ?>


                        <?php foreach (
                            array_reverse(
                                $assignmentHistory
                            )
                            as $historyEvent
                        ): ?>


                            <div class="assignment-history-item">


                                <span class="assignment-history-dot">
                                </span>


                                <div class="assignment-history-event">

                                    <?= esc(
                                        isset(
                                            $historyEvent[
                                                'event'
                                            ]
                                        )
                                            ? $historyEvent[
                                                'event'
                                            ]
                                            : 'Assignment updated'
                                    ) ?>

                                </div>


                                <div class="assignment-history-description">

                                    <?= esc(
                                        isset(
                                            $historyEvent[
                                                'description'
                                            ]
                                        )
                                            ? $historyEvent[
                                                'description'
                                            ]
                                            : ''
                                    ) ?>

                                </div>


                                <div class="assignment-history-time">

                                    <?= esc(
                                        $formatHistoryTime(
                                            isset(
                                                $historyEvent[
                                                    'time'
                                                ]
                                            )
                                                ? $historyEvent[
                                                    'time'
                                                ]
                                                : ''
                                        )
                                    ) ?>

                                </div>


                            </div>


                        <?php endforeach; ?>


                    <?php endif; ?>


                </div>


            </section>


            <!-- =================================================
                 STATUS HISTORY
            ================================================== -->

            <section class="ticket-side-panel">


                <div class="ticket-section-header">


                    <h2 class="ticket-section-title">
                        Status History
                    </h2>


                    <span class="ticket-section-count">

                        <?= count(
                            $statusHistory
                        ) ?>

                    </span>


                </div>


                <div class="ticket-side-body">


                    <?php if (empty($statusHistory)): ?>

                        <div class="ticket-empty-block">

                            <div class="ticket-empty-title">
                                No status changes
                            </div>

                            <div class="ticket-empty-text">
                                Lifecycle transitions will appear here.
                            </div>

                        </div>

                    <?php else: ?>

                        <?php foreach ($statusHistory as $statusEvent): ?>

                            <div class="activity-item">

                                <span class="activity-dot"></span>

                                <div class="activity-event">
                                    <?= esc(
                                        (isset($statusEvent['from_status'])
                                            ? $statusEvent['from_status']
                                            : '-')
                                        . ' → '
                                        . (isset($statusEvent['to_status'])
                                            ? $statusEvent['to_status']
                                            : '-')
                                    ) ?>
                                </div>

                                <?php if (!empty($statusEvent['reason'])): ?>

                                    <div class="activity-description">
                                        <?= esc($statusEvent['reason']) ?>
                                    </div>

                                <?php endif; ?>

                                <?php if (!empty($statusEvent['changed_by_id'])): ?>

                                    <div class="activity-description">
                                        Changed by user <?= esc($statusEvent['changed_by_id']) ?>
                                    </div>

                                <?php endif; ?>

                                <div class="activity-time">
                                    <?= esc(
                                        $formatHistoryTime(
                                            isset($statusEvent['created_at'])
                                                ? $statusEvent['created_at']
                                                : ''
                                        )
                                    ) ?>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>


                </div>


            </section>


        </aside>


    </div>


</div>


<!-- =========================================================
     CENTRAL TICKET LIFECYCLE MODAL
========================================================= -->

<div
    id="lifecycleModal"
    class="assignment-modal-backdrop"
    aria-hidden="true"
    onclick="closeLifecycleModalFromBackdrop(event)"
>


    <div
        class="assignment-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="lifecycleModalTitle"
    >


        <div class="assignment-modal-header">

            <div>

                <h2
                    id="lifecycleModalTitle"
                    class="assignment-modal-title"
                >
                    Change Ticket Status
                </h2>

                <p class="assignment-modal-subtitle">
                    <?= esc($ticketId) ?>
                    · Current status: <?= esc($ticketStatus) ?>
                </p>

            </div>

            <button
                type="button"
                class="assignment-modal-close"
                onclick="closeLifecycleModal()"
                aria-label="Close"
            >
                ×
            </button>

        </div>


        <form
            id="lifecycleForm"
            method="post"
            action="<?= esc($statusChangeAction, 'attr') ?>"
            onsubmit="return validateLifecycleForm();"
        >

            <?= csrf_field() ?>

            <div class="assignment-modal-body">

                <div
                    id="lifecycleStatusField"
                    class="assignment-field"
                >

                    <label for="lifecycleToStatus">
                        New Status
                    </label>

                    <select
                        id="lifecycleToStatus"
                        name="to_status"
                        onchange="updateLifecycleReasonRequirement()"
                    >

                        <option value="">
                            Select status
                        </option>

                        <?php foreach ($lifecycleAllowedTransitions as $statusOption): ?>

                            <option
                                value="<?= esc($statusOption, 'attr') ?>"
                            >
                                <?= esc($statusOption) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="assignment-field">

                    <label
                        id="lifecycleReasonLabel"
                        for="lifecycleReason"
                    >
                        Reason / Note
                    </label>

                    <textarea
                        id="lifecycleReason"
                        name="reason"
                        placeholder="Optional note for this status change"
                    ></textarea>

                    <div
                        id="lifecycleReasonHint"
                        class="assignment-hint"
                    >
                        The reason is stored permanently in Ticket Status History.
                    </div>

                </div>


                <div class="assignment-auto-box">

                    <div class="assignment-auto-box-title">
                        Central lifecycle rule
                    </div>

                    <div class="assignment-auto-box-text">
                        Every lifecycle transition updates the ticket, writes
                        permanent status history and creates a ticket activity event.
                    </div>

                </div>

            </div>


            <div class="assignment-modal-footer">

                <button
                    type="button"
                    class="assignment-cancel"
                    onclick="closeLifecycleModal()"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="assignment-submit"
                    id="lifecycleSubmitButton"
                >
                    Change Status
                </button>

            </div>

        </form>


    </div>


</div>


<?php if (
    $isAssigned
    && $canTicketUnassign
): ?>

<form
    id="unassignTicketForm"
    method="post"
    action="<?= esc(
        $unassignAction,
        'attr'
    ) ?>"
    style="display:none"
>
    <?= csrf_field() ?>
</form>

<?php endif; ?>


<!-- =========================================================
     ASSIGNMENT MODAL
========================================================= -->

<div
    id="assignmentModal"
    class="assignment-modal-backdrop"
    aria-hidden="true"
    onclick="
        closeAssignmentModalFromBackdrop(
            event
        )
    "
>


    <div
        class="assignment-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="assignmentModalTitle"
    >


        <div class="assignment-modal-header">


            <div>


                <h2
                    id="assignmentModalTitle"
                    class="assignment-modal-title"
                >

                    <?=
                        $isAssigned
                            ? 'Reassign Ticket'
                            : 'Assign Ticket'
                    ?>

                </h2>


                <p class="assignment-modal-subtitle">

                    <?= esc(
                        $ticketId
                    ) ?>

                    ·

                    <?= esc(
                        $ticketSubject
                    ) ?>

                </p>


            </div>


            <button
                type="button"
                class="assignment-modal-close"
                onclick="
                    closeAssignmentModal()
                "
                aria-label="Close"
            >
                ×
            </button>


        </div>


        <div class="assignment-modal-body">


            <!-- =================================================
                 MODE
            ================================================== -->

            <div class="assignment-mode">


                <div class="assignment-mode-option">


                    <input
                        type="radio"
                        id="assignmentModeManual"
                        name="assignment_mode"
                        value="manual"
                        checked
                        onchange="
                            changeAssignmentMode(
                                'manual'
                            )
                        "
                    >


                    <label
                        for="assignmentModeManual"
                        class="assignment-mode-label"
                    >

                        <strong>
                            Manual Assignment
                        </strong>

                        <span>
                            Select the team and support
                            agent yourself.
                        </span>

                    </label>


                </div>


                <?php if ($canTicketAutoAssign): ?>

                <div class="assignment-mode-option">


                    <input
                        type="radio"
                        id="assignmentModeAuto"
                        name="assignment_mode"
                        value="automatic"
                        onchange="
                            changeAssignmentMode(
                                'automatic'
                            )
                        "
                    >


                    <label
                        for="assignmentModeAuto"
                        class="assignment-mode-label"
                    >

                        <strong>
                            Automatic Assignment
                        </strong>

                        <span>
                            Let the assignment engine select
                            the best eligible agent.
                        </span>

                    </label>


                </div>

                <?php endif; ?>


            </div>


            <!-- =================================================
                 MANUAL ASSIGNMENT
            ================================================== -->

            <form
                id="manualAssignmentForm"
                method="post"
                action="<?= esc(
                    $manualAssignmentAction,
                    'attr'
                ) ?>"
            >


                <?= csrf_field() ?>


                <div class="assignment-field">


                    <label for="assignmentTeam">
                        Team
                    </label>


                    <select
                        id="assignmentTeam"
                        name="team_id"
                        required
                        onchange="
                            loadAssignmentAgents(
                                this.value
                            )
                        "
                    >


                        <option value="">
                            Select support team
                        </option>


                        <?php foreach (
                            $teams
                            as $teamItem
                        ): ?>


                            <?php

                            $teamItemId =
                                isset(
                                    $teamItem['id']
                                )
                                    ? (string)
                                        $teamItem['id']
                                    : '';


                            $teamItemName =
                                isset(
                                    $teamItem['name']
                                )
                                    ? (string)
                                        $teamItem['name']
                                    : '';

                            ?>


                            <?php if (
                                $teamItemId !== ''
                                &&
                                $teamItemName !== ''
                            ): ?>


                                <option
                                    value="<?= esc(
                                        $teamItemId,
                                        'attr'
                                    ) ?>"
                                    <?=
                                        $teamItemName
                                            ===
                                            $currentTeam
                                                ? 'selected'
                                                : ''
                                    ?>
                                >

                                    <?= esc(
                                        $teamItemName
                                    ) ?>

                                </option>


                            <?php endif; ?>


                        <?php endforeach; ?>


                    </select>


                </div>


                <div class="assignment-field">


                    <label for="assignmentMember">
                        Agent
                    </label>


                    <select
                        id="assignmentMember"
                        name="member_id"
                        required
                    >

                        <option value="">
                            Select support agent
                        </option>

                    </select>


                    <div class="assignment-hint">

                        Manual assignment uses eligible agents who are
                        Available or Busy and still have capacity. Away,
                        Offline and capacity-full agents are blocked.

                    </div>


                </div>


            </form>


            <?php if ($canTicketAutoAssign): ?>

            <!-- =================================================
                 AUTOMATIC ASSIGNMENT
            ================================================== -->

            <form
                id="automaticAssignmentForm"
                class="assignment-hidden"
                method="post"
                action="<?= esc(
                    $autoAssignmentAction,
                    'attr'
                ) ?>"
            >


                <?= csrf_field() ?>


                <!--
                    IMPORTANT FIX:

                    The previous automatic form did NOT
                    send team_id.

                    That caused autoAssignTicket() to fail
                    for an unassigned ticket.
                -->

                <div class="assignment-field">


                    <label for="automaticAssignmentTeam">
                        Team
                    </label>


                    <select
                        id="automaticAssignmentTeam"
                        name="team_id"
                        required
                    >


                        <option value="">
                            Select support team
                        </option>


                        <?php foreach (
                            $teams
                            as $teamItem
                        ): ?>


                            <?php

                            $teamItemId =
                                isset(
                                    $teamItem['id']
                                )
                                    ? (string)
                                        $teamItem['id']
                                    : '';


                            $teamItemName =
                                isset(
                                    $teamItem['name']
                                )
                                    ? (string)
                                        $teamItem['name']
                                    : '';

                            ?>


                            <?php if (
                                $teamItemId !== ''
                                &&
                                $teamItemName !== ''
                            ): ?>


                                <option
                                    value="<?= esc(
                                        $teamItemId,
                                        'attr'
                                    ) ?>"
                                    <?=
                                        $teamItemName
                                            ===
                                            $currentTeam
                                                ? 'selected'
                                                : ''
                                    ?>
                                >

                                    <?= esc(
                                        $teamItemName
                                    ) ?>

                                </option>


                            <?php endif; ?>


                        <?php endforeach; ?>


                    </select>


                </div>


                <div class="assignment-field">


                    <label for="assignmentRule">
                        Assignment Rule
                    </label>


                    <select
                        id="assignmentRule"
                        name="assignment_rule"
                        required
                    >


                        <?php foreach (
                            $assignmentRules
                            as $ruleId => $ruleName
                        ): ?>


                            <option
                                value="<?= esc(
                                    $ruleId,
                                    'attr'
                                ) ?>"
                            >

                                <?= esc(
                                    $ruleName
                                ) ?>

                            </option>


                        <?php endforeach; ?>


                    </select>


                </div>


                <div class="assignment-auto-box">


                    <div class="assignment-auto-box-title">

                        How automatic assignment works

                    </div>


                    <div class="assignment-auto-box-text">

                        The engine checks team membership,
                        assignment eligibility and
                        availability, then applies the
                        selected assignment rule.

                    </div>


                </div>


            </form>

            <?php endif; ?>


        </div>


        <div class="assignment-modal-footer">


            <button
                type="button"
                class="assignment-cancel"
                onclick="
                    closeAssignmentModal()
                "
            >
                Cancel
            </button>


            <button
                type="button"
                class="assignment-submit"
                id="assignmentSubmitButton"
                onclick="
                    submitAssignment()
                "
            >

                <?=
                    $isAssigned
                        ? 'Reassign Ticket'
                        : 'Assign Ticket'
                ?>

            </button>


        </div>


    </div>


</div>


<?php if ($canEscalateTicket): ?>

<div
    id="escalateTicketModal"
    class="assignment-modal-backdrop"
    aria-hidden="true"
    onclick="closeEscalateTicketModalFromBackdrop(event)"
>
    <div
        class="assignment-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="escalateTicketModalTitle"
    >
        <div class="assignment-modal-header">
            <div>
                <h2
                    id="escalateTicketModalTitle"
                    class="assignment-modal-title"
                >
                    Escalate Ticket
                </h2>
                <p class="assignment-modal-subtitle" id="escalateModalSubtitle">
                    <?= esc($ticketId) ?>
                    · <span id="escalateModalLevel"><?= esc(isset($escalationContext['current_level']) ? $escalationContext['current_level'] : '') ?></span>
                    <span id="escalateModalFunctionWrap"><?= !empty($escalationContext['current_function']) ? ' — ' . esc($escalationContext['current_function']) : '' ?></span>
                </p>
            </div>
            <button
                type="button"
                class="assignment-modal-close"
                onclick="closeEscalateTicketModal()"
                aria-label="Close"
            >
                ×
            </button>
        </div>

        <form
            id="escalateTicketForm"
            method="post"
            action="<?= esc($escalateAction, 'attr') ?>"
            onsubmit="return validateEscalateTicketForm();"
        >
            <?= csrf_field() ?>
            <input
                type="hidden"
                name="expected_person_id"
                value="<?= (int) (isset($escalationContext['expected_person_id']) ? $escalationContext['expected_person_id'] : 0) ?>"
            >
            <input
                type="hidden"
                name="expected_team_id"
                value="<?= (int) (isset($escalationContext['expected_team_id']) ? $escalationContext['expected_team_id'] : 0) ?>"
            >

            <div class="assignment-modal-body">
                <div class="assignment-auto-box">
                    <div class="assignment-auto-box-title">Current Team</div>
                    <div class="assignment-auto-box-text" id="escalateCurrentTeamBox">
                        <span id="escalateCurrentTeamName"><?= esc(isset($escalationContext['current_team']) ? $escalationContext['current_team'] : '') ?></span>
                        <span id="escalateCurrentTeamLevelLine"<?= empty($escalationContext['current_level']) ? ' style="display:none"' : '' ?>>
                            <br><span id="escalateCurrentTeamLevel"><?= esc(isset($escalationContext['current_level']) ? $escalationContext['current_level'] : '') ?></span>
                            <span id="escalateCurrentTeamFunction"><?= !empty($escalationContext['current_function']) ? ' — ' . esc($escalationContext['current_function']) : '' ?></span>
                        </span>
                        <span id="escalateCurrentAssigneeLine"<?= (empty($escalationContext['current_email']) && empty($escalationContext['current_person'])) ? ' style="display:none"' : '' ?>>
                            <br><span id="escalateCurrentAssignee"><?= esc(!empty($escalationContext['current_email']) ? $escalationContext['current_email'] : (isset($escalationContext['current_person']) ? $escalationContext['current_person'] : '')) ?></span>
                        </span>
                    </div>
                </div>

                <div class="assignment-auto-box" id="escalateDefaultDestBox"<?= empty($escalationContext['default_team_id']) ? ' style="display:none"' : '' ?>>
                    <div class="assignment-auto-box-title">Default Escalation Destination</div>
                    <div class="assignment-auto-box-text" id="escalateDefaultDestText">
                        <?php
                        $escDefaultTeamId = isset($escalationContext['default_team_id'])
                            ? (int) $escalationContext['default_team_id']
                            : 0;
                        $escDefaultName = '';
                        foreach ((isset($escalationContext['destination_teams']) ? $escalationContext['destination_teams'] : array()) as $escTeam) {
                            if ((int) $escTeam['id'] === $escDefaultTeamId) {
                                $escDefaultName = isset($escTeam['name']) ? (string) $escTeam['name'] : '';
                                break;
                            }
                        }
                        echo esc($escDefaultName !== '' ? $escDefaultName : ($escDefaultTeamId > 0 ? ('Team #' . $escDefaultTeamId) : ''));
                        ?>
                    </div>
                </div>

                <div class="assignment-field">
                    <label for="escalateTeamId">Escalate To Team</label>
                    <select
                        id="escalateTeamId"
                        name="team_id"
                        onchange="syncEscalateTicketTeam()"
                        required
                    >
                        <option value="">Select team</option>
                        <?php
                        foreach ((isset($escalationContext['destination_teams']) ? $escalationContext['destination_teams'] : array()) as $escTeam):
                            $escTeamId = (int) $escTeam['id'];
                        ?>
                            <option
                                value="<?= $escTeamId ?>"
                                <?= $escDefaultTeamId > 0 && $escDefaultTeamId === $escTeamId ? 'selected' : '' ?>
                            >
                                <?= esc(isset($escTeam['name']) ? $escTeam['name'] : '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="assignment-auto-box" id="escalateNextLevelBox"<?= (empty($escalationContext['next_level']) && empty($escalationContext['next_function'])) ? ' style="display:none"' : '' ?>>
                    <div class="assignment-auto-box-title">Next level</div>
                    <div class="assignment-auto-box-text" id="escalateNextLevelText">
                        <?= esc(isset($escalationContext['next_level']) ? $escalationContext['next_level'] : '') ?>
                        <?= (!empty($escalationContext['next_level']) && !empty($escalationContext['next_function'])) ? ' — ' : '' ?>
                        <?= esc(isset($escalationContext['next_function']) ? $escalationContext['next_function'] : '') ?>
                    </div>
                </div>

                <div class="assignment-field">
                    <label for="escalateReason">Escalation Reason</label>
                    <textarea
                        id="escalateReason"
                        name="reason"
                        required
                        placeholder="Required. Visible to support only. Customers will not see this note."
                    ></textarea>
                    <div class="assignment-hint">
                        Stored as an internal note and in escalation history. Does not satisfy First Response or Next Response SLA.
                    </div>
                </div>

                <div class="assignment-field">
                    <label>Destination Agent</label>
                    <label class="assignment-hint" style="display:block;margin:6px 0">
                        <input
                            type="radio"
                            name="mode"
                            value="auto"
                            checked
                            onchange="syncEscalateTicketMode()"
                        >
                        Auto-route to eligible agent (or queue to team)
                    </label>
                    <label class="assignment-hint" style="display:block;margin:6px 0">
                        <input
                            type="radio"
                            name="mode"
                            value="manual"
                            onchange="syncEscalateTicketMode()"
                        >
                        Select destination agent (optional path)
                    </label>
                </div>

                <div id="escalateAutoHint" class="assignment-auto-box">
                    <div class="assignment-auto-box-title">Routing</div>
                    <div class="assignment-auto-box-text" id="escalateRoutingHint">
                        <?php if (!empty($escalationContext['escalation_mode']) && $escalationContext['escalation_mode'] === 'flexible'): ?>
                            Flexible team escalation — destination agents are not filtered by L1/L2/L3 membership function.
                            If no agent is eligible, the ticket stays on the destination team unassigned.
                        <?php else: ?>
                            Expertise Based — only
                            <?= esc(isset($escalationContext['next_function']) ? $escalationContext['next_function'] : 'next-level') ?>
                            members of the destination team are considered.
                        <?php endif; ?>
                    </div>
                </div>

                <div id="escalateManualField" class="assignment-field" style="display:none">
                    <label for="escalateMemberId">Destination Agent</label>
                    <select id="escalateMemberId" name="member_id">
                        <option value="">Select agent</option>
                    </select>
                </div>
            </div>

            <div class="assignment-modal-footer">
                <button
                    type="button"
                    class="assignment-cancel"
                    onclick="closeEscalateTicketModal()"
                >
                    Cancel
                </button>
                <button type="submit" class="assignment-submit">
                    Escalate Ticket
                </button>
            </div>
        </form>
    </div>
</div>

<?php endif; ?>


<script>

/* =========================================================
   TEAM MEMBER DATA
========================================================= */

var customerSupportTeamMembers =
    <?= json_encode(
        $teamMembers,
        JSON_HEX_TAG
        |
        JSON_HEX_APOS
        |
        JSON_HEX_AMP
        |
        JSON_HEX_QUOT
    ) ?>;


var customerSupportCurrentAgentId =
    <?= json_encode(
        $currentAgentId
    ) ?>;


var customerSupportCurrentAgentName =
    <?= json_encode(
        $currentAgent
    ) ?>;


var customerSupportIsAssigned =
    <?= $isAssigned
        ? 'true'
        : 'false'
    ?>;


var customerSupportEscalationTeams =
    <?= json_encode(
        isset($escalationContext['destination_teams'])
            ? $escalationContext['destination_teams']
            : array(),
        JSON_HEX_TAG
        | JSON_HEX_APOS
        | JSON_HEX_AMP
        | JSON_HEX_QUOT
    ) ?>;


/* =========================================================
   CENTRAL TICKET LIFECYCLE
========================================================= */

var lifecycleMode =
    'status';


var lifecycleCurrentStatus =
    <?= json_encode($lifecycleCurrentStatus) ?>;


var lifecycleStatusUrl =
    <?= json_encode($statusChangeAction) ?>;


var lifecycleResolveUrl =
    <?= json_encode($resolveAction) ?>;


var lifecycleCloseUrl =
    <?= json_encode($closeAction) ?>;


var lifecycleReopenUrl =
    <?= json_encode($reopenAction) ?>;


function openLifecycleModal(mode)
{
    var modal =
        document.getElementById(
            'lifecycleModal'
        );

    var form =
        document.getElementById(
            'lifecycleForm'
        );

    var title =
        document.getElementById(
            'lifecycleModalTitle'
        );

    var statusField =
        document.getElementById(
            'lifecycleStatusField'
        );

    var statusSelect =
        document.getElementById(
            'lifecycleToStatus'
        );

    var reason =
        document.getElementById(
            'lifecycleReason'
        );

    var reasonLabel =
        document.getElementById(
            'lifecycleReasonLabel'
        );

    var reasonHint =
        document.getElementById(
            'lifecycleReasonHint'
        );

    var submitButton =
        document.getElementById(
            'lifecycleSubmitButton'
        );

    if (
        !modal
        || !form
        || !title
        || !statusField
        || !statusSelect
        || !reason
        || !reasonLabel
        || !reasonHint
        || !submitButton
    ) {
        return;
    }

    lifecycleMode =
        mode || 'status';

    reason.value =
        '';

    reason.required =
        false;

    statusSelect.required =
        false;

    statusSelect.disabled =
        false;

    statusSelect.value =
        '';

    statusField.classList.remove(
        'assignment-hidden'
    );

    reasonLabel.textContent =
        'Reason / Note';

    reason.placeholder =
        'Optional note for this status change';

    reasonHint.textContent =
        'The reason is stored permanently in Ticket Status History.';

    form.action =
        lifecycleStatusUrl;

    title.textContent =
        'Change Ticket Status';

    submitButton.textContent =
        'Change Status';

    statusSelect.required =
        true;

    if (lifecycleMode === 'resolve') {
        form.action =
            lifecycleResolveUrl;

        title.textContent =
            'Resolve Ticket';

        submitButton.textContent =
            'Resolve Ticket';

        statusField.classList.add(
            'assignment-hidden'
        );

        statusSelect.disabled =
            true;

        statusSelect.required =
            false;

        reasonLabel.textContent =
            'Resolution Note *';

        reason.placeholder =
            'Describe how the issue was resolved';

        reasonHint.textContent =
            'A resolution note is required and is stored permanently.';

        reason.required =
            true;

    } else if (lifecycleMode === 'close') {
        form.action =
            lifecycleCloseUrl;

        title.textContent =
            'Close Ticket';

        submitButton.textContent =
            'Close Ticket';

        statusField.classList.add(
            'assignment-hidden'
        );

        statusSelect.disabled =
            true;

        statusSelect.required =
            false;

        reasonLabel.textContent =
            'Closing Note';

        reason.placeholder =
            'Optional note before closing the ticket';

        reasonHint.textContent =
            'Closing is allowed only from Resolved status.';

    } else if (lifecycleMode === 'reopen') {
        form.action =
            lifecycleReopenUrl;

        title.textContent =
            'Reopen Ticket';

        submitButton.textContent =
            'Reopen Ticket';

        statusField.classList.add(
            'assignment-hidden'
        );

        statusSelect.disabled =
            true;

        statusSelect.required =
            false;

        reasonLabel.textContent =
            'Reopen Reason *';

        reason.placeholder =
            'Explain why this ticket is being reopened';

        reasonHint.textContent =
            'A reopen reason is required and becomes part of lifecycle history.';

        reason.required =
            true;
    }

    modal.classList.add(
        'is-open'
    );

    modal.setAttribute(
        'aria-hidden',
        'false'
    );

    document.body.style.overflow =
        'hidden';

    if (lifecycleMode === 'status') {
        updateLifecycleReasonRequirement();
    }
}


function closeLifecycleModal()
{
    var modal =
        document.getElementById(
            'lifecycleModal'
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

    document.body.style.overflow =
        '';
}


function closeLifecycleModalFromBackdrop(event)
{
    if (
        event
        && event.target
        && event.target.id === 'lifecycleModal'
    ) {
        closeLifecycleModal();
    }
}


function updateLifecycleReasonRequirement()
{
    if (lifecycleMode !== 'status') {
        return;
    }

    var statusSelect =
        document.getElementById(
            'lifecycleToStatus'
        );

    var reason =
        document.getElementById(
            'lifecycleReason'
        );

    var label =
        document.getElementById(
            'lifecycleReasonLabel'
        );

    var hint =
        document.getElementById(
            'lifecycleReasonHint'
        );

    if (!statusSelect || !reason || !label || !hint) {
        return;
    }

    var targetStatus =
        String(statusSelect.value || '');

    var isReopen =
        (
            lifecycleCurrentStatus === 'Resolved'
            || lifecycleCurrentStatus === 'Closed'
        )
        && targetStatus === 'Open';

    reason.required =
        targetStatus === 'Resolved'
        || isReopen;

    if (targetStatus === 'Resolved') {
        label.textContent =
            'Resolution Note *';

        reason.placeholder =
            'Describe how the issue was resolved';

        hint.textContent =
            'Resolution requires a note.';

    } else if (isReopen) {
        label.textContent =
            'Reopen Reason *';

        reason.placeholder =
            'Explain why this ticket is being reopened';

        hint.textContent =
            'Reopening requires a reason.';

    } else {
        label.textContent =
            'Reason / Note';

        reason.placeholder =
            'Optional note for this status change';

        hint.textContent =
            'The reason is stored permanently in Ticket Status History.';
    }
}


function validateLifecycleForm()
{
    var statusSelect =
        document.getElementById(
            'lifecycleToStatus'
        );

    var reason =
        document.getElementById(
            'lifecycleReason'
        );

    if (lifecycleMode === 'status') {
        if (!statusSelect || !statusSelect.value) {
            alert('Please select a ticket status.');
            return false;
        }
    }

    if (reason && reason.required && !reason.value.trim()) {
        alert(
            lifecycleMode === 'resolve'
                ? 'Please enter a resolution note.'
                : 'Please enter the required reason.'
        );

        reason.focus();
        return false;
    }

    return true;
}


/* =========================================================
   COMPOSER
========================================================= */

var composerMode =
    <?= json_encode($initialComposerMode === 'internal' ? 'internal' : 'reply') ?>;


var ticketReplyUrl =
    <?= json_encode(
        site_url(
            'customer-support/tickets/'
            . rawurlencode(
                $ticketId
            )
            . '/reply'
        )
    ) ?>;


var ticketInternalNoteUrl =
    <?= json_encode(
        site_url(
            'customer-support/tickets/'
            . rawurlencode(
                $ticketId
            )
            . '/internal-note'
        )
    ) ?>;



var ticketAttachmentPolicy =
    <?= json_encode(isset($ticketAttachmentPolicy) && is_array($ticketAttachmentPolicy) ? $ticketAttachmentPolicy : array()) ?>;


var ticketAttachmentMaxFiles =
    ticketAttachmentPolicy.max_files
        ? parseInt(ticketAttachmentPolicy.max_files, 10)
        : 5;


var ticketAttachmentMaxBytes =
    ticketAttachmentPolicy.http_bytes
        ? parseInt(ticketAttachmentPolicy.http_bytes, 10)
        : (10 * 1024 * 1024);


var ticketAttachmentMaxMb =
    ticketAttachmentPolicy.http_mb
        ? parseInt(ticketAttachmentPolicy.http_mb, 10)
        : 10;


var ticketAttachmentAllowedExtensions =
    [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'gif',
        'pdf',
        'txt',
        'log',
        'csv'
    ];


function goBackToTickets()
{

    window.location.href =
        <?= json_encode(
            site_url(
                'customer-support/tickets'
            )
        ) ?>;

}


function setComposerMode(
    mode,
    button
)
{

    composerMode =
        mode;


    var tabs =
        document.querySelectorAll(
            '.composer-tab'
        );


    Array.prototype.forEach.call(
        tabs,
        function (tab) {

            tab.classList.remove(
                'active'
            );
        }
    );


    if (button) {

        button.classList.add(
            'active'
        );
    }


    var form =
        document.getElementById(
            'ticketMessageForm'
        );


    var input =
        document.getElementById(
            'ticketReply'
        );


    var sendButton =
        document.getElementById(
            'ticketSendButton'
        );


    if (
        !form
        ||
        !input
        ||
        !sendButton
    ) {

        return;
    }


    if (
        mode === 'internal'
    ) {

        form.action =
            ticketInternalNoteUrl;


        input.placeholder =
            'Write an internal note...';


        sendButton.textContent =
            'Add Note';

    } else {

        form.action =
            ticketReplyUrl;


        input.placeholder =
            'Write a reply...';


        sendButton.textContent =
            'Send Reply';
    }


    renderTicketAttachmentList();

}


function openTicketAttachmentPicker()
{

    var input =
        document.getElementById(
            'ticketAttachments'
        );


    if (input) {

        input.click();
    }

}


function getTicketAttachmentExtension(
    fileName
)
{

    fileName =
        String(
            fileName
            ||
            ''
        );


    var index =
        fileName.lastIndexOf(
            '.'
        );


    if (
        index < 0
        ||
        index ===
        fileName.length - 1
    ) {

        return '';
    }


    return fileName
        .substring(
            index + 1
        )
        .toLowerCase();

}


function formatTicketAttachmentBytes(
    bytes
)
{

    bytes =
        Number(
            bytes
            ||
            0
        );


    if (
        bytes < 1024
    ) {

        return bytes
            +
            ' B';
    }


    if (
        bytes < 1024 * 1024
    ) {

        return (
            bytes
            /
            1024
        ).toFixed(
            1
        )
            +
            ' KB';
    }


    return (
        bytes
        /
        (
            1024
            *
            1024
        )
    ).toFixed(
        1
    )
        +
        ' MB';

}


function handleTicketAttachmentSelection(
    input
)
{

    if (!input) {

        return;
    }


    var files =
        Array.prototype.slice.call(
            input.files
            ||
            []
        );


    if (
        files.length
        >
        ticketAttachmentMaxFiles
    ) {

        alert(
            'A maximum of '
            +
            ticketAttachmentMaxFiles
            +
            ' attachments is allowed per message.'
        );


        input.value =
            '';


        renderTicketAttachmentList();

        return;
    }


    for (
        var index = 0;
        index < files.length;
        index++
    ) {

        var file =
            files[
                index
            ];


        var extension =
            getTicketAttachmentExtension(
                file.name
            );


        if (
            ticketAttachmentAllowedExtensions
                .indexOf(
                    extension
                )
            ===
            -1
        ) {

            alert(
                'Unsupported attachment type: '
                +
                file.name
                +
                '.'
            );


            input.value =
                '';


            renderTicketAttachmentList();

            return;
        }


        if (
            file.size
            >
            ticketAttachmentMaxBytes
        ) {

            alert(
                file.name
                +
                ' is larger than the '
                +
                ticketAttachmentMaxMb
                +
                ' MB per-file limit.'
            );


            input.value =
                '';


            renderTicketAttachmentList();

            return;
        }
    }


    renderTicketAttachmentList();

}


function renderTicketAttachmentList()
{

    var input =
        document.getElementById(
            'ticketAttachments'
        );


    var container =
        document.getElementById(
            'ticketAttachmentList'
        );


    if (
        !input
        ||
        !container
    ) {

        return;
    }


    container.innerHTML =
        '';


    var files =
        Array.prototype.slice.call(
            input.files
            ||
            []
        );


    if (
        files.length === 0
    ) {

        container.classList.remove(
            'has-files'
        );

        return;
    }


    container.classList.add(
        'has-files'
    );


    files.forEach(
        function (
            file,
            index
        ) {

            var chip =
                document.createElement(
                    'div'
                );


            chip.className =
                'composer-attachment-chip';


            var name =
                document.createElement(
                    'span'
                );


            name.className =
                'composer-attachment-chip-name';


            name.textContent =
                file.name
                +
                ' · '
                +
                formatTicketAttachmentBytes(
                    file.size
                );


            var remove =
                document.createElement(
                    'button'
                );


            remove.type =
                'button';


            remove.className =
                'composer-attachment-chip-remove';


            remove.setAttribute(
                'aria-label',
                'Remove '
                +
                file.name
            );


            remove.textContent =
                '×';


            remove.addEventListener(
                'click',
                function () {

                    removeTicketAttachment(
                        index
                    );
                }
            );


            chip.appendChild(
                name
            );


            chip.appendChild(
                remove
            );


            container.appendChild(
                chip
            );
        }
    );


    var help =
        document.createElement(
            'div'
        );


    help.className =
        'composer-attachment-help';


    help.textContent =
        composerMode === 'internal'
            ? 'These attachments are support-only because this is an Internal Note.'
            : 'These attachments are part of the customer-visible reply.';


    container.appendChild(
        help
    );

}


function removeTicketAttachment(
    removeIndex
)
{

    var input =
        document.getElementById(
            'ticketAttachments'
        );


    if (!input) {

        return;
    }


    if (
        typeof DataTransfer
        ===
        'undefined'
    ) {

        input.value =
            '';


        renderTicketAttachmentList();

        return;
    }


    var transfer =
        new DataTransfer();


    Array.prototype.forEach.call(
        input.files
        ||
        [],
        function (
            file,
            index
        ) {

            if (
                index !==
                removeIndex
            ) {

                transfer.items.add(
                    file
                );
            }
        }
    );


    input.files =
        transfer.files;


    renderTicketAttachmentList();

}


function validateTicketMessageForm()
{

    var form =
        document.getElementById(
            'ticketMessageForm'
        );


    var input =
        document.getElementById(
            'ticketReply'
        );


    var sendButton =
        document.getElementById(
            'ticketSendButton'
        );


    if (
        !form
        ||
        !input
    ) {

        return false;
    }


    var message =
        input.value.trim();

    // Append the agent's saved support signature on public replies only.
    if (
        composerMode !== 'internal'
        && window.csPersonal
        && window.csPersonal.signature
    ) {
        var signature = String(window.csPersonal.signature).replace(/^\s+|\s+$/g, '');
        if (signature !== '' && message.indexOf(signature) === -1) {
            message = message + '\n\n' + signature;
            input.value = message;
        }
    }


    var attachmentInput =
        document.getElementById(
            'ticketAttachments'
        );


    var attachmentCount =
        (
            attachmentInput
            &&
            attachmentInput.files
        )
            ? attachmentInput.files.length
            : 0;


    if (
        !message
        &&
        attachmentCount === 0
    ) {

        alert(
            composerMode === 'internal'
                ? 'Please enter an internal note or attach a file.'
                : 'Please enter a reply or attach a file.'
        );


        input.focus();

        return false;
    }


    /*
     * Ensure the correct endpoint is used even
     * if the tab state changed before submit.
     */
    form.action =
        composerMode === 'internal'
            ? ticketInternalNoteUrl
            : ticketReplyUrl;


    if (sendButton) {

        sendButton.disabled =
            true;


        sendButton.textContent =
            composerMode === 'internal'
                ? 'Adding Note...'
                : 'Sending...';
    }


    return true;

}


/* =========================================================
   ASSIGNMENT MODAL
========================================================= */

function openAssignmentModal()
{

    var modal =
        document.getElementById(
            'assignmentModal'
        );


    if (!modal) {

        return;
    }


    modal.classList.add(
        'is-open'
    );


    modal.setAttribute(
        'aria-hidden',
        'false'
    );


    document.body.style.overflow =
        'hidden';


    var manualMode =
        document.getElementById(
            'assignmentModeManual'
        );


    if (manualMode) {

        manualMode.checked =
            true;
    }


    changeAssignmentMode(
        'manual'
    );


    var teamSelect =
        document.getElementById(
            'assignmentTeam'
        );


    if (
        teamSelect
        &&
        teamSelect.value
    ) {

        loadAssignmentAgents(
            teamSelect.value
        );
    }

}


function closeAssignmentModal()
{

    var modal =
        document.getElementById(
            'assignmentModal'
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


    document.body.style.overflow =
        '';

}


function closeAssignmentModalFromBackdrop(
    event
)
{

    if (
        event
        &&
        event.target
        &&
        event.target.id
            ===
            'assignmentModal'
    ) {

        closeAssignmentModal();
    }

}


function changeAssignmentMode(mode)
{

    var manualForm =
        document.getElementById(
            'manualAssignmentForm'
        );


    var automaticForm =
        document.getElementById(
            'automaticAssignmentForm'
        );


    var submitButton =
        document.getElementById(
            'assignmentSubmitButton'
        );


    if (
        !manualForm
        ||
        !automaticForm
        ||
        !submitButton
    ) {

        return;
    }


    if (
        mode
        ===
        'automatic'
    ) {

        manualForm.classList.add(
            'assignment-hidden'
        );


        automaticForm.classList.remove(
            'assignment-hidden'
        );


        submitButton.textContent =
            'Auto Assign Ticket';

    } else {

        automaticForm.classList.add(
            'assignment-hidden'
        );


        manualForm.classList.remove(
            'assignment-hidden'
        );


        submitButton.textContent =
            customerSupportIsAssigned

                ? 'Reassign Ticket'

                : 'Assign Ticket';
    }

}


/* =========================================================
   LOAD ELIGIBLE TEAM AGENTS
========================================================= */

function loadAssignmentAgents(teamId)
{

    var memberSelect =
        document.getElementById(
            'assignmentMember'
        );


    if (!memberSelect) {

        return;
    }


    memberSelect.innerHTML =
        '<option value="">Select support agent</option>';


    if (!teamId) {

        return;
    }


    var members =
        customerSupportTeamMembers[
            teamId
        ];


    if (
        !Array.isArray(
            members
        )
        ||
        members.length === 0
    ) {

        memberSelect.innerHTML =
            '<option value="">No team members available</option>';

        return;
    }


    var eligibleCount =
        0;


    members.forEach(
        function (member) {


            var eligible =
                member.manual_assignment_allowed
                    === true
                ||
                member.manual_assignment_allowed
                    === 1
                ||
                member.manual_assignment_allowed
                    === '1';


            if (
                member.manual_assignment_allowed === undefined
            ) {

                var legacyEligible =
                    member.eligible_for_assignment === true
                    || member.eligible_for_assignment === 1
                    || member.eligible_for_assignment === '1';

                var legacyStatus =
                    String(
                        member.presence_status
                        || member.status
                        || ''
                    );

                eligible =
                    legacyEligible
                    && legacyStatus !== 'Offline'
                    && legacyStatus !== 'Away';
            }


            if (!eligible) {
                return;
            }


            eligibleCount++;


            var option =
                document.createElement(
                    'option'
                );


            option.value =
                member.id
                ||
                '';


            var presence =
                member.presence_status
                || member.status
                || 'Offline';

            var openTickets =
                parseInt(
                    member.open_tickets
                    || 0,
                    10
                );

            var maxTickets =
                parseInt(
                    member.max_active_tickets
                    || 0,
                    10
                );

            var capacityLabel =
                maxTickets > 0
                    ? openTickets + '/' + maxTickets + ' open'
                    : openTickets + ' open · unlimited';

            option.textContent =
                (member.name || 'Unknown')
                + ' · '
                + presence
                + ' · '
                + capacityLabel;


            if (

                String(
                    member.id
                    ||
                    ''
                )
                ===
                String(
                    customerSupportCurrentAgentId
                )

                ||

                (
                    !customerSupportCurrentAgentId

                    &&

                    String(
                        member.name
                        ||
                        ''
                    )
                    ===
                    String(
                        customerSupportCurrentAgentName
                    )
                )
            ) {

                option.selected =
                    true;
            }


            memberSelect.appendChild(
                option
            );

        }
    );


    if (
        eligibleCount === 0
    ) {

        memberSelect.innerHTML =
            '<option value="">No manually routable agents available</option>';
    }

}


/* =========================================================
   UNASSIGN TICKET
========================================================= */

function unassignCustomerSupportTicket()
{

    var form =
        document.getElementById(
            'unassignTicketForm'
        );


    if (!form) {

        return;
    }


    var confirmed = window.confirm(
        'Unassign this ticket from the current agent? The ticket will remain in its current support team.'
    );


    if (!confirmed) {

        return;
    }


    form.submit();
}


/* =========================================================
   SUBMIT ASSIGNMENT
========================================================= */

function submitAssignment()
{

    var automatic =
        document.getElementById(
            'assignmentModeAuto'
        );


    if (
        automatic
        &&
        automatic.checked
    ) {

        var automaticTeam =
            document.getElementById(
                'automaticAssignmentTeam'
            );


        var automaticForm =
            document.getElementById(
                'automaticAssignmentForm'
            );


        if (
            !automaticTeam
            ||
            !automaticTeam.value
        ) {

            alert(
                'Please select a support team.'
            );

            return;
        }


        if (automaticForm) {

            automaticForm.submit();
        }


        return;
    }


    var team =
        document.getElementById(
            'assignmentTeam'
        );


    var member =
        document.getElementById(
            'assignmentMember'
        );


    var manualForm =
        document.getElementById(
            'manualAssignmentForm'
        );


    if (
        !team
        ||
        !team.value
    ) {

        alert(
            'Please select a support team.'
        );

        return;
    }


    if (
        !member
        ||
        !member.value
    ) {

        alert(
            'Please select an eligible support agent.'
        );

        return;
    }


    if (manualForm) {

        manualForm.submit();
    }

}


function openEscalateTicketModal()
{
    var modal = document.getElementById('escalateTicketModal');
    if (!modal) {
        return;
    }
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    syncEscalateTicketMode();
    syncEscalateTicketTeam();
}


function closeEscalateTicketModal()
{
    var modal = document.getElementById('escalateTicketModal');
    if (!modal) {
        return;
    }
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
}


function closeEscalateTicketModalFromBackdrop(event)
{
    if (event && event.target && event.target.id === 'escalateTicketModal') {
        closeEscalateTicketModal();
    }
}


function getEscalateTicketMode()
{
    var radios = document.querySelectorAll('#escalateTicketForm input[name="mode"]');
    var i;
    for (i = 0; i < radios.length; i++) {
        if (radios[i].checked) {
            return radios[i].value;
        }
    }
    return 'auto';
}


function syncEscalateTicketMode()
{
    var mode = getEscalateTicketMode();
    var autoHint = document.getElementById('escalateAutoHint');
    var manualField = document.getElementById('escalateManualField');
    if (autoHint) {
        autoHint.style.display = mode === 'auto' ? '' : 'none';
    }
    if (manualField) {
        manualField.style.display = mode === 'manual' ? '' : 'none';
    }
    if (mode === 'manual') {
        syncEscalateTicketTeam();
    }
}


function findEscalateTeam(teamId)
{
    var teams = customerSupportEscalationTeams || [];
    var i;
    for (i = 0; i < teams.length; i++) {
        if (String(teams[i].id) === String(teamId)) {
            return teams[i];
        }
    }
    return null;
}


function syncEscalateTicketTeam()
{
    var teamSelect = document.getElementById('escalateTeamId');
    var memberSelect = document.getElementById('escalateMemberId');
    if (!memberSelect) {
        return;
    }

    memberSelect.innerHTML = '';
    var placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Select agent';
    memberSelect.appendChild(placeholder);

    if (!teamSelect || !teamSelect.value) {
        return;
    }

    var team = findEscalateTeam(teamSelect.value);
    if (!team || !team.members) {
        return;
    }

    var i;
    for (i = 0; i < team.members.length; i++) {
        var option = document.createElement('option');
        option.value = team.members[i].id;
        option.textContent = team.members[i].name
            ? team.members[i].name
            : ('Agent ' + team.members[i].id);
        memberSelect.appendChild(option);
    }
}


function validateEscalateTicketForm()
{
    var teamSelect = document.getElementById('escalateTeamId');
    if (!teamSelect || !teamSelect.value) {
        alert('Please select a destination team.');
        return false;
    }

    var reason = document.getElementById('escalateReason');
    if (!reason || !String(reason.value || '').trim()) {
        alert('Escalation reason is required.');
        return false;
    }

    if (getEscalateTicketMode() === 'manual') {
        var memberSelect = document.getElementById('escalateMemberId');
        if (!memberSelect || !memberSelect.value) {
            alert('Please select a destination agent.');
            return false;
        }
    }

    return true;
}


/* =========================================================
   KEYBOARD
========================================================= */

document.addEventListener(
    'keydown',
    function (event) {

        if (
            event.key
            ===
            'Escape'
        ) {

            closeAssignmentModal();
            closeLifecycleModal();
            closeEscalateTicketModal();
        }
    }
);


/* =========================================================
   BUILD 14 KNOWLEDGE BASE TICKET PANEL
========================================================= */

(function () {
    var panel = document.getElementById('csKbTicketPanel');
    if (!panel) {
        return;
    }

    var searchBtn = document.getElementById('csKbTicketSearchBtn');
    var queryInput = document.getElementById('csKbTicketQuery');
    var results = document.getElementById('csKbTicketResults');
    var ticketNumber = <?= json_encode(isset($ticket['id']) ? (string) $ticket['id'] : (string) $ticketId) ?>;
    var csrfName = <?= json_encode(csrf_token()) ?>;
    var csrfHash = <?= json_encode(csrf_hash()) ?>;
    var searchUrl = <?= json_encode(site_url('customer-support/knowledge/search')) ?>;
    var insertUrl = <?= json_encode(site_url('customer-support/tickets/' . rawurlencode(isset($ticket['id']) ? (string) $ticket['id'] : (string) $ticketId) . '/knowledge/insert')) ?>;
    var previewBase = <?= json_encode(site_url('customer-support/knowledge/articles')) ?>;
    var canReply = <?= !empty($canTicketReply) && empty($lifecycleIsClosed) ? 'true' : 'false' ?>;

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderArticles(articles) {
        if (!results) {
            return;
        }
        if (!articles || !articles.length) {
            results.innerHTML = '<div class="cs-kb-ticket-item"><small>No matching articles.</small></div>';
            return;
        }
        var html = '';
        for (var i = 0; i < articles.length; i++) {
            var row = articles[i];
            html += '<div class="cs-kb-ticket-item"><strong>' + escapeHtml(row.title) + '</strong>';
            html += '<small>' + escapeHtml(row.category || '');
            if (row.is_internal) {
                html += ' · Internal';
            }
            html += '</small><div class="cs-kb-ticket-actions">';
            html += '<a class="ticket-detail-button" href="' + escapeHtml(row.preview_url || (previewBase + '/' + row.id + '/preview?ticket=' + encodeURIComponent(ticketNumber))) + '" target="_blank" rel="noopener">Preview</a>';
            if (canReply && row.can_share) {
                html += '<button class="ticket-detail-button" type="button" data-kb-insert="link" data-article-id="' + parseInt(row.id, 10) + '">Insert link</button>';
                html += '<button class="ticket-detail-button" type="button" data-kb-insert="content" data-article-id="' + parseInt(row.id, 10) + '">Insert content</button>';
            } else if (canReply) {
                html += '<small>' + escapeHtml(row.share_blocked_reason || 'Cannot insert into a public reply.') + '</small>';
            }
            html += '</div></div>';
        }
        results.innerHTML = html;
    }

    function runSearch() {
        var q = queryInput ? queryInput.value.replace(/^\s+|\s+$/g, '') : '';
        if (!q) {
            return;
        }
        var url = searchUrl + '?q=' + encodeURIComponent(q) + '&ticket=' + encodeURIComponent(ticketNumber) + '&limit=8';
        fetch(url, { credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                if (!payload || !payload.success) {
                    results.innerHTML = '<div class="cs-kb-ticket-item"><small>' + escapeHtml(payload && payload.message ? payload.message : 'Search failed.') + '</small></div>';
                    return;
                }
                renderArticles(payload.articles || []);
            })
            .catch(function () {
                results.innerHTML = '<div class="cs-kb-ticket-item"><small>Knowledge Base search failed.</small></div>';
            });
    }

    function insertArticle(articleId, mode) {
        var body = new FormData();
        body.append(csrfName, csrfHash);
        body.append('article_id', articleId);
        body.append('mode', mode);
        fetch(insertUrl, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                if (!payload || !payload.success) {
                    window.alert(payload && payload.message ? payload.message : 'This article cannot be inserted into a public reply.');
                    return;
                }
                var composer = document.getElementById('ticketReply');
                if (!composer) {
                    return;
                }
                if (typeof setComposerMode === 'function' && document.getElementById('replyComposerTab')) {
                    setComposerMode('reply', document.getElementById('replyComposerTab'));
                }
                composer.value = (composer.value ? composer.value.replace(/\s+$/, '') + '\n\n' : '') + payload.text;
                composer.focus();
            })
            .catch(function () {
                window.alert('The article could not be inserted.');
            });
    }

    if (searchBtn) {
        searchBtn.addEventListener('click', runSearch);
    }
    if (queryInput) {
        queryInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                runSearch();
            }
        });
    }
    panel.addEventListener('click', function (event) {
        var button = event.target.closest('[data-kb-insert]');
        if (!button) {
            return;
        }
        insertArticle(button.getAttribute('data-article-id'), button.getAttribute('data-kb-insert'));
    });
})();


/* =========================================================
   INITIALIZE CURRENT ASSIGNMENT
========================================================= */

document.addEventListener(
    'DOMContentLoaded',
    function () {


        var teamSelect =
            document.getElementById(
                'assignmentTeam'
            );


        if (
            teamSelect
            &&
            teamSelect.value
        ) {

            loadAssignmentAgents(
                teamSelect.value
            );
        }

    }
);

function csMentionSuggest(textarea)
{
    var box = document.getElementById('csMentionBox');
    var form = document.getElementById('ticketMessageForm');
    if (!box || !form || form.action.indexOf('internal-note') === -1) {
        if (box) {
            box.setAttribute('hidden', 'hidden');
        }
        return;
    }

    var value = String(textarea.value || '');
    var match = value.match(/@([A-Za-z0-9._-]{1,40})$/);
    if (!match) {
        box.setAttribute('hidden', 'hidden');
        return;
    }

    fetch(<?= json_encode(site_url('customer-support/notifications/mentions/search')) ?> + '?q=' + encodeURIComponent(match[1]), {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
    }).then(function (res) {
        return res.json();
    }).then(function (data) {
        if (!data || !data.ok || !data.people || !data.people.length) {
            box.setAttribute('hidden', 'hidden');
            return;
        }

        box.innerHTML = data.people.map(function (person) {
            return '<button type="button" onclick="csInsertMention(' + person.id + ', ' + JSON.stringify(person.name) + ')">@' + person.name + '</button>';
        }).join('');
        box.removeAttribute('hidden');
    }).catch(function () {});
}

function csInsertMention(id, name)
{
    var textarea = document.getElementById('ticketReply');
    var box = document.getElementById('csMentionBox');
    if (!textarea) {
        return;
    }

    textarea.value = String(textarea.value || '').replace(/@([A-Za-z0-9._-]{1,40})$/, '@' + name + '@{' + id + '} ');
    if (box) {
        box.setAttribute('hidden', 'hidden');
    }
    textarea.focus();
}

</script>
<style>
.cs-mention-box{margin:6px 0;display:flex;flex-wrap:wrap;gap:6px}
.cs-mention-box button{border:1px solid #d3dbe8;background:var(--cs-surface);border-radius:999px;padding:4px 10px;cursor:pointer}
.cs-mention-help{color:var(--cs-text-muted);font-size:12px;margin:6px 0 0}
</style>

<?php if (!empty($applicableMacros) && (!empty($authorization['permissions']['macro.apply']) || !empty($authorization['permissions']['__all__']))): ?>
<div id="csMacroModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.45);align-items:center;justify-content:center;z-index:9999;padding:16px">
    <div style="background:var(--cs-surface);border-radius:14px;max-width:520px;width:100%;padding:18px">
        <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:12px">
            <h3 style="margin:0;font-size:1.1rem">Apply Macro</h3>
            <button type="button" class="ticket-detail-button" onclick="document.getElementById('csMacroModal').style.display='none'">Close</button>
        </div>
        <form method="post" action="<?= site_url('customer-support/tickets/' . rawurlencode(isset($ticket['id']) ? $ticket['id'] : $ticketId) . '/macros/apply') ?>">
            <?= csrf_field() ?>
            <div style="margin-bottom:10px">
                <label style="display:block;font-size:.85rem;color:var(--cs-text-muted);margin-bottom:4px">Macro</label>
                <select name="macro_id" required style="width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:10px">
                    <option value="">Select macro</option>
                    <?php foreach ($applicableMacros as $macro): ?>
                        <option value="<?= (int) $macro['id'] ?>"><?= esc($macro['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="margin-bottom:12px">
                <label style="display:block;font-size:.85rem;color:var(--cs-text-muted);margin-bottom:4px">Public reply preview / override (optional)</label>
                <textarea name="public_reply" rows="4" style="width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:10px" placeholder="Only used when the macro includes a public_reply action"></textarea>
            </div>
            <button type="submit" class="ticket-detail-button" style="background:var(--cs-brand);color:#fff">Confirm Apply Macro</button>
        </form>
    </div>
</div>
<?php endif; ?>
<?php if ($csTicketJson !== ''): ?>
<script>
(function () {
    var endpoint = <?= json_encode($csTicketJson) ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function fail(message) {
        var note = document.createElement('div');
        note.className = 'ticket-empty-block';
        note.textContent = message;
        var heading = document.querySelector('.ticket-detail-heading');
        if (heading) heading.insertAdjacentElement('afterend', note);
        document.querySelectorAll('button,input[type="submit"]').forEach(function (button) { button.disabled = true; });
    }
    fetch(endpoint, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'}).then(function (response) {
        return response.json().then(function (body) {
            if (!response.ok || !body.success) throw new Error((body && body.message) || 'Unable to load this ticket.');
            return body.data || {};
        });
    }).then(function (data) {
        var ticket = data.ticket || {};
        var number = ticket.id || '';
        if (!number) throw new Error('Ticket not found.');
        document.querySelectorAll('[href],[action]').forEach(function (node) {
            ['href', 'action'].forEach(function (attr) {
                var value = node.getAttribute(attr);
                if (value && value.indexOf('__CS_TICKET__') !== -1) {
                    node.setAttribute(attr, value.split('__CS_TICKET__').join(encodeURIComponent(number)));
                }
            });
        });
        var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        var textNode;
        while ((textNode = walker.nextNode())) {
            if (textNode.nodeValue && textNode.nodeValue.indexOf('__CS_TICKET__') !== -1) {
                textNode.nodeValue = textNode.nodeValue.split('__CS_TICKET__').join(number);
            }
        }
        var shown = document.querySelector('.ticket-number');
        if (shown) shown.textContent = number;
        var subject = document.querySelector('.ticket-detail-subject');
        if (subject) subject.textContent = ticket.subject || 'Untitled Ticket';
        var teamLabel = ticket.team || ticket.team_name || '';
        var agentLabel = ticket.agent || ticket.assigned_agent || ticket.assignee_name || '';
        document.querySelectorAll('.detail-row').forEach(function (row) {
            var label = row.querySelector('.detail-label');
            var value = row.querySelector('.detail-value');
            if (!label || !value) return;
            var key = String(label.textContent || '').trim().toLowerCase();
            if (key === 'team' && teamLabel) value.textContent = teamLabel;
            if (key === 'agent') value.textContent = agentLabel || 'Unassigned';
        });
        document.querySelectorAll('.assignment-summary-team').forEach(function (node) {
            if (teamLabel) node.textContent = teamLabel;
        });
        document.querySelectorAll('.assignment-summary-name').forEach(function (node) {
            node.textContent = agentLabel || 'Unassigned';
        });
        var host = document.querySelector('#cs-ticket-conversation .ticket-conversation-body');
        var messages = ticket.conversation || [];
        if (host) {
            host.innerHTML = messages.length ? messages.map(function (message) {
                var files = (message.attachments || []).map(function (file) {
                    return '<a href="<?= site_url('customer-support/tickets') ?>/' + encodeURIComponent(number) + '/attachments/' + (parseInt(file.id, 10) || 0) + '">' + text(file.original_file_name || file.name || 'Attachment') + '</a>';
                }).join(' ');
                return '<article class="ticket-message"><div><strong>' + text(message.name || '') + '</strong> <span>' + text(message.time || '') + '</span></div><div>' + text(message.message || '').replace(/\n/g, '<br>') + '</div>' + (files ? '<div>' + files + '</div>' : '') + '</article>';
            }).join('') : '<div class="ticket-empty-block"><div class="ticket-empty-title">No conversation yet</div></div>';
            var count = document.querySelector('#cs-ticket-conversation .ticket-section-count');
            if (count) count.textContent = String(messages.length);
        }
        if (typeof customerSupportTeamMembers !== 'undefined') {
            customerSupportTeamMembers = data.teamMembers || [];
        }
        var teamSelect = document.getElementById('assignmentTeam');
        if (teamSelect) {
            (data.teams || []).forEach(function (team) {
                var option = document.createElement('option');
                option.value = team.id;
                option.textContent = team.name || team.team_name || '';
                teamSelect.appendChild(option);
            });
            if (typeof loadAssignmentAgents === 'function' && teamSelect.value) loadAssignmentAgents(teamSelect.value);
        }
        var macroSelect = document.querySelector('#csMacroModal select');
        if (macroSelect) {
            (data.applicableMacros || []).forEach(function (macro) {
                var option = document.createElement('option');
                option.value = macro.id;
                option.textContent = macro.name || '';
                macroSelect.appendChild(option);
            });
        }
        var activityHost = document.getElementById('csTicketActivityBody');
        var activityCount = document.getElementById('csTicketActivityCount');
        var activityRows = ticket.activity || [];
        if (activityHost) {
            if (!activityRows.length) {
                activityHost.innerHTML = '<div class="ticket-empty-block"><div class="ticket-empty-title">No activity yet</div><div class="ticket-empty-text">Ticket lifecycle activity will appear here.</div></div>';
            } else {
                activityHost.innerHTML = activityRows.map(function (event) {
                    return '<div class="activity-item">'
                        + '<span class="activity-dot"></span>'
                        + '<div class="activity-event">' + text(event.event || 'Activity') + '</div>'
                        + '<div class="activity-description">' + text(event.description || '') + '</div>'
                        + '<div class="activity-time">' + text(event.time || '') + '</div>'
                        + '</div>';
                }).join('');
            }
        }
        if (activityCount) activityCount.textContent = String(activityRows.length);

        var esc = data.escalationContext || {};
        if (typeof customerSupportEscalationTeams !== 'undefined') {
            customerSupportEscalationTeams = esc.destination_teams || [];
        }
        var expectedPerson = document.querySelector('#escalateTicketForm input[name="expected_person_id"]');
        if (expectedPerson) expectedPerson.value = String(esc.expected_person_id || 0);
        var expectedTeam = document.querySelector('#escalateTicketForm input[name="expected_team_id"]');
        if (expectedTeam) expectedTeam.value = String(esc.expected_team_id || 0);

        var currentTeamName = document.getElementById('escalateCurrentTeamName');
        if (currentTeamName) currentTeamName.textContent = esc.current_team || '';
        var currentLevel = document.getElementById('escalateCurrentTeamLevel');
        var currentLevelLine = document.getElementById('escalateCurrentTeamLevelLine');
        var currentFunction = document.getElementById('escalateCurrentTeamFunction');
        if (currentLevel) currentLevel.textContent = esc.current_level || '';
        if (currentFunction) currentFunction.textContent = esc.current_function ? (' — ' + esc.current_function) : '';
        if (currentLevelLine) currentLevelLine.style.display = esc.current_level ? '' : 'none';
        var modalLevel = document.getElementById('escalateModalLevel');
        if (modalLevel) modalLevel.textContent = esc.current_level || '';
        var modalFunctionWrap = document.getElementById('escalateModalFunctionWrap');
        if (modalFunctionWrap) modalFunctionWrap.textContent = esc.current_function ? (' — ' + esc.current_function) : '';
        var assigneeLine = document.getElementById('escalateCurrentAssigneeLine');
        var assignee = document.getElementById('escalateCurrentAssignee');
        var assigneeText = esc.current_email || esc.current_person || '';
        if (assignee) assignee.textContent = assigneeText;
        if (assigneeLine) assigneeLine.style.display = assigneeText ? '' : 'none';

        var defaultId = String(esc.default_team_id || '');
        var defaultName = '';
        (esc.destination_teams || []).forEach(function (team) {
            if (team && String(team.id) === defaultId) defaultName = team.name || ('Team #' + team.id);
        });
        var defaultBox = document.getElementById('escalateDefaultDestBox');
        var defaultText = document.getElementById('escalateDefaultDestText');
        if (defaultText) defaultText.textContent = defaultName || (defaultId ? ('Team #' + defaultId) : '');
        if (defaultBox) defaultBox.style.display = defaultId ? '' : 'none';

        var nextBox = document.getElementById('escalateNextLevelBox');
        var nextText = document.getElementById('escalateNextLevelText');
        if (nextText) {
            nextText.textContent = (esc.next_level || '') + ((esc.next_level && esc.next_function) ? ' — ' : '') + (esc.next_function || '');
        }
        if (nextBox) nextBox.style.display = (esc.next_level || esc.next_function) ? '' : 'none';

        var routingHint = document.getElementById('escalateRoutingHint');
        if (routingHint) {
            if (esc.escalation_mode === 'flexible') {
                routingHint.textContent = 'Flexible team escalation — destination agents are not filtered by L1/L2/L3 membership function. If no agent is eligible, the ticket stays on the destination team unassigned.';
            } else {
                routingHint.textContent = 'Expertise Based — only ' + (esc.next_function || 'next-level') + ' members of the destination team are considered.';
            }
        }

        var teamSelectEsc = document.getElementById('escalateTeamId');
        if (teamSelectEsc) {
            teamSelectEsc.innerHTML = '<option value="">Select team</option>';
            (esc.destination_teams || []).forEach(function (team) {
                if (!team || team.id == null) return;
                var option = document.createElement('option');
                option.value = String(team.id);
                option.textContent = team.name || ('Team #' + team.id);
                if (defaultId && String(team.id) === defaultId) option.selected = true;
                teamSelectEsc.appendChild(option);
            });
            if (typeof syncEscalateTicketTeam === 'function') syncEscalateTicketTeam();
        }
        var showEscalate = !!(esc.can_escalate);
        document.querySelectorAll('.cs-escalate-ticket-btn').forEach(function (button) {
            button.style.display = showEscalate ? '' : 'none';
            if (showEscalate) button.disabled = false;
        });
        var modal = document.getElementById('escalateTicketModal');
        if (modal && !showEscalate) {
            modal.setAttribute('data-cs-escalate-ready', '0');
        } else if (modal) {
            modal.setAttribute('data-cs-escalate-ready', '1');
        }
    }).catch(function (error) { fail(error.message || 'Unable to load this ticket.'); });
})();
</script>
<?php endif; ?>
