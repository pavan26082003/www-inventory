<?php
$state = isset($csatSurveyState) && is_array($csatSurveyState) ? $csatSurveyState : array();
$token = isset($csatToken) ? (string) $csatToken : '';
$preselect = isset($csatPreselect) ? (int) $csatPreselect : 0;
$survey = isset($state['survey']) && is_array($state['survey']) ? $state['survey'] : array();
$response = isset($state['response']) && is_array($state['response']) ? $state['response'] : array();
$labels = isset($state['rating_labels']) && is_array($state['rating_labels'])
    ? $state['rating_labels']
    : array(1 => 'Very Dissatisfied', 2 => 'Dissatisfied', 3 => 'Neutral', 4 => 'Satisfied', 5 => 'Very Satisfied');
$ticketNumber = isset($survey['ticket_number']) ? (string) $survey['ticket_number'] : '';
?>
<style>
.csat-box{max-width:640px}.csat-stars{display:flex;gap:8px;margin:14px 0}.csat-stars label{cursor:pointer;font-size:28px;color:#cbd5e1}.csat-stars input{position:absolute;opacity:0}.csat-stars input:checked + span,.csat-stars label:hover span{color:#d97706}.csat-stars span{color:#cbd5e1}.field{width:100%;padding:11px 12px;border:1px solid #dfe4ec;border-radius:10px}
</style>
<div class="csat-box">
    <div class="page-head">
        <div>
            <h1>How was your support experience?</h1>
            <?php if ($ticketNumber !== ''): ?>
                <p>Ticket <?= esc($ticketNumber) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($ticketNumber !== ''): ?>
            <a class="btn btn-light" href="<?= esc(site_url('customer-support/portal/tickets/' . rawurlencode($ticketNumber))) ?>">Open ticket</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($state['not_found'])): ?>
        <div class="card panel" style="padding:20px">This survey is not available.</div>
    <?php elseif (!empty($state['submitted'])): ?>
        <div class="card panel" style="padding:20px">
            <p><?= esc(isset($state['thank_you_message']) ? $state['thank_you_message'] : 'Thank you for your feedback.') ?></p>
            <?php if (!empty($response['rating'])): ?>
                <p style="color:#d97706;font-size:22px;letter-spacing:2px"><?= str_repeat('★', (int) $response['rating']) . str_repeat('☆', 5 - (int) $response['rating']) ?></p>
                <?php if (!empty($response['comment'])): ?>
                    <p><?= nl2br(esc($response['comment'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($response['submitted_at'])): ?>
                    <p style="color:#6d778a;font-size:12px">Submitted <?= esc($response['submitted_at']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php elseif (!empty($state['expired']) || empty($state['can_rate'])): ?>
        <div class="card panel" style="padding:20px">This survey is no longer available.</div>
    <?php else: ?>
        <form class="card panel" style="padding:20px" method="post" action="<?= esc(site_url('customer-support/csat/' . rawurlencode($token))) ?>">
            <?= csrf_field() ?>
            <div class="csat-stars">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <label>
                        <input type="radio" name="rating" value="<?= $i ?>" <?= $preselect === $i ? 'checked' : '' ?> required>
                        <span title="<?= esc(isset($labels[$i]) ? $labels[$i] : (string) $i) ?>">★</span>
                    </label>
                <?php endfor; ?>
            </div>
            <?php if (!empty($state['comment_enabled'])): ?>
                <label style="font-weight:800;display:block;margin-bottom:8px">Tell us more (optional)</label>
                <textarea class="field" name="comment" rows="4" maxlength="4000" placeholder="What went well, or what could we improve?"></textarea>
            <?php endif; ?>
            <div style="display:flex;justify-content:flex-end;margin-top:12px">
                <button class="btn btn-primary" type="submit">Submit Feedback</button>
            </div>
        </form>
    <?php endif; ?>
</div>
