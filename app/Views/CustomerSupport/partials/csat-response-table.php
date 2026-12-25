<?php
$tableRows = isset($tableRows) && is_array($tableRows) ? $tableRows : array();
$tableTitle = isset($tableTitle) ? $tableTitle : 'CSAT Responses';
$tableSub = isset($tableSub) ? $tableSub : 'All customer satisfaction responses.';
$showFollowUp = !empty($showFollowUp);
$feedbackPage = isset($feedback['page']) ? (int) $feedback['page'] : 1;
$feedbackPages = isset($feedback['pages']) ? (int) $feedback['pages'] : 1;
$feedbackTotal = isset($feedback['total']) ? (int) $feedback['total'] : count($tableRows);
?>
<article class="cs-hp-card">
    <div class="cs-hp-card-head">
        <div class="cs-hp-card-title">
            <span class="cs-hp-tile orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
            <div><h2><?= esc($tableTitle) ?></h2><p><?= esc($tableSub) ?></p></div>
        </div>
        <form class="cs-hp-tools" method="get" action="<?= esc(site_url('customer-support/happiness'), 'attr') ?>">
            <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
            <input type="hidden" name="date_from" value="<?= esc(isset($filters['date_from']) ? $filters['date_from'] : '', 'attr') ?>">
            <input type="hidden" name="date_to" value="<?= esc(isset($filters['date_to']) ? $filters['date_to'] : '', 'attr') ?>">
            <input type="hidden" name="branch_id" value="<?= esc(isset($filters['branch_id']) ? $filters['branch_id'] : '', 'attr') ?>">
            <input type="hidden" name="period" value="<?= esc(isset($filters['period']) ? $filters['period'] : 'daily', 'attr') ?>">
            <label class="cs-hp-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="search" value="<?= esc(isset($filters['search']) ? $filters['search'] : '', 'attr') ?>" placeholder="Search customer, ticket...">
            </label>
            <select name="team_id" aria-label="Team" onchange="this.form.submit()">
                <option value="">All Teams</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?= (int) $team['id'] ?>" <?= !empty($filters['team_id']) && (int) $filters['team_id'] === (int) $team['id'] ? 'selected' : '' ?>><?= esc($team['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="assigned_agent_id" aria-label="Agent" onchange="this.form.submit()">
                <option value="">All Agents</option>
                <?php
                $agentOptions = array();
                if (isset($overview['agents']) && is_array($overview['agents'])) {
                    $agentOptions = $overview['agents'];
                } elseif (isset($reports['agents']) && is_array($reports['agents'])) {
                    $agentOptions = $reports['agents'];
                }
                foreach ($agentOptions as $agent):
                ?>
                    <option value="<?= (int) $agent['group_id'] ?>" <?= !empty($filters['assigned_agent_id']) && (int) $filters['assigned_agent_id'] === (int) $agent['group_id'] ? 'selected' : '' ?>><?= esc($agent['group_label']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="rating" aria-label="Rating" onchange="this.form.submit()">
                <option value="">All Ratings</option>
                <?php for ($star = 5; $star >= 1; $star--): ?>
                    <option value="<?= $star ?>" <?= !empty($filters['rating']) && (int) $filters['rating'] === $star ? 'selected' : '' ?>><?= $star ?> stars</option>
                <?php endfor; ?>
            </select>
        </form>
    </div>
    <div class="cs-hp-table-wrap">
        <table class="cs-hp-table">
            <thead>
                <tr>
                    <th>Ticket</th><th>Customer</th><th>Resolved By</th><th>Team</th><th>Rating</th><th>Feedback</th><th>Responded At</th><th>Actions</th>
                </tr>
            </thead>
            <tbody id="csCsatFeedbackRows">
            <?php if (!empty($csCsatJson)): ?>
                <tr><td colspan="8" class="cs-hp-muted">Loading responses...</td></tr>
            <?php elseif (empty($tableRows)): ?>
                <tr><td colspan="8" class="cs-hp-muted">No submitted responses match these filters.</td></tr>
            <?php endif; ?>
            <?php foreach ($tableRows as $row): ?>
                <?php
                $who = !empty($row['company_name']) ? $row['company_name'] : (isset($row['customer_name']) ? $row['customer_name'] : 'Customer');
                $comment = isset($row['comment']) ? (string) $row['comment'] : '';
                $preview = function_exists('mb_strimwidth') ? mb_strimwidth($comment, 0, 42, '…') : substr($comment, 0, 42);
                $detail = array(
                    'Ticket' => isset($row['ticket_number']) ? (string) $row['ticket_number'] : '',
                    'Customer' => (string) $who,
                    'Score' => isset($row['rating']) ? (string) $row['rating'] : '',
                    'Feedback' => $comment,
                    'Resolved by' => isset($row['agent_name']) ? (string) $row['agent_name'] : '',
                    'Team' => isset($row['team_name']) ? (string) $row['team_name'] : '',
                    'Responded at' => isset($row['submitted_at']) ? (string) $row['submitted_at'] : '',
                    'Source' => isset($row['source']) ? (string) $row['source'] : '',
                    'Cycle' => isset($row['resolution_cycle']) ? (string) $row['resolution_cycle'] : ''
                );
                ?>
                <tr>
                    <td><a href="<?= esc(site_url('customer-support/tickets/' . rawurlencode((string) $row['ticket_number'])), 'attr') ?>"><?= esc($row['ticket_number']) ?></a></td>
                    <td><?= esc($who) ?></td>
                    <td><?= esc(isset($row['agent_name']) && $row['agent_name'] !== '' ? $row['agent_name'] : 'Unassigned') ?></td>
                    <td><?= esc(isset($row['team_name']) && $row['team_name'] !== '' ? $row['team_name'] : '—') ?></td>
                    <td><?= $stars(isset($row['rating']) ? $row['rating'] : 0) ?></td>
                    <td title="<?= esc($comment, 'attr') ?>"><?= esc($preview) ?></td>
                    <td><?= esc($fmtDateTime(isset($row['submitted_at']) ? $row['submitted_at'] : '')) ?></td>
                    <td>
                        <button class="cs-hp-eye" type="button" aria-label="View response" data-csat-detail="<?= esc(json_encode($detail), 'attr') ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                        <?php if ($showFollowUp): ?>
                            <form method="post" action="<?= esc(site_url('customer-support/happiness/follow-up'), 'attr') ?>" style="margin-top:6px">
                                <?= csrf_field() ?>
                                <input type="hidden" name="survey_id" value="<?= (int) $row['survey_id'] ?>">
                                <select name="follow_up_status">
                                    <?php foreach (array('OPEN' => 'Open', 'IN_PROGRESS' => 'In progress', 'COMPLETED' => 'Completed') as $key => $label): ?>
                                        <option value="<?= $key ?>" <?= isset($row['follow_up_status']) && $row['follow_up_status'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="cs-hp-btn" type="submit" style="height:28px;margin-top:4px">Save follow-up</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="cs-hp-pager">
        <span><?= (int) $feedbackTotal ?> responses</span>
        <?php if ($feedbackPage > 1): ?><a href="<?= esc($qs(array('tab' => $tab, 'page' => $feedbackPage - 1)), 'attr') ?>">Previous</a><?php endif; ?>
        <span><?= (int) $feedbackPage ?> / <?= max(1, (int) $feedbackPages) ?></span>
        <?php if ($feedbackPage < $feedbackPages): ?><a href="<?= esc($qs(array('tab' => $tab, 'page' => $feedbackPage + 1)), 'attr') ?>">Next</a><?php endif; ?>
    </div>
</article>
