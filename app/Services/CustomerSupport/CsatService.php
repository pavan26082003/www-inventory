<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CsatModel;
use App\Models\CustomerSupport\CsatSurveyModel;
use App\Models\CustomerSupport\TicketModel;

/**
 * Build 15 CSAT / Customer Happiness.
 *
 * Lifecycle hooks live here so controllers never create surveys themselves.
 * Ticket status changes remain owned by TicketLifecycleService. CSAT failures
 * are isolated and never roll back a successful resolve/close/reopen.
 *
 * PHP 7.4.33 compatible.
 */
class CsatService
{
    const COMMENT_MAX = 4000;
    const MAX_SEND_ATTEMPTS = 5;

    /** @var CsatModel */
    protected $settingsModel;

    /** @var CsatSurveyModel */
    protected $surveyModel;

    /** @var TicketModel */
    protected $ticketModel;

    public function __construct()
    {
        $this->settingsModel = new CsatModel();
        $this->surveyModel = new CsatSurveyModel();
        $this->ticketModel = new TicketModel();
    }

    public function isReady()
    {
        return $this->settingsModel->isReady() && $this->surveyModel->isReady();
    }

    public function getSettings()
    {
        return $this->settingsModel->getSettings();
    }

    public function saveSettings(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException('CSAT tables are not installed.');
        }

        return $this->settingsModel->saveSettings($data, $actorId);
    }

    /**
     * Called after TicketLifecycleService has already persisted the status.
     */
    public function onTicketStatusChanged($ticketNumber, $fromStatus, $toStatus)
    {
        if (!$this->isReady()) {
            return null;
        }

        $fromStatus = $this->normalizeLifecycleStatus($fromStatus);
        $toStatus = $this->normalizeLifecycleStatus($toStatus);

        if ($this->isReopen($fromStatus, $toStatus)) {
            return $this->onTicketReopened($ticketNumber);
        }

        if ($this->isEligibleTriggerStatus($toStatus)) {
            return $this->onTicketResolved($ticketNumber, $toStatus);
        }

        return null;
    }

    public function onTicketResolved($ticketNumber, $toStatus = null)
    {
        if (!$this->isReady()) {
            return null;
        }

        if (!FeatureFlagService::enabled('csat')) {
            return null;
        }

        $settings = $this->settingsModel->getSettings();
        if (empty($settings['enabled'])) {
            return null;
        }

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        if (!$ticket) {
            return null;
        }

        $status = $toStatus !== null
            ? $this->normalizeLifecycleStatus($toStatus)
            : $this->normalizeLifecycleStatus(isset($ticket['status']) ? $ticket['status'] : '');

        if (!$this->matchesTrigger($settings['trigger_rule'], $status)) {
            return null;
        }

        if (!$this->ticketIsCustomerFacing($ticket)) {
            return null;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        if ($ticketId <= 0) {
            return null;
        }

        $open = $this->surveyModel->getOpenSurveyForTicket($ticketId);
        if ($open) {
            return $open;
        }

        $latest = $this->surveyModel->getLatestForTicket($ticketId);
        if (
            $latest
            && isset($latest['status'])
            && $latest['status'] === CsatSurveyModel::STATUS_SUBMITTED
            && $status === TicketLifecycleService::STATUS_CLOSED
        ) {
            return $latest;
        }

        $now = date('Y-m-d H:i:s');
        $delay = max(0, (int) $settings['send_delay_minutes']);
        $expiryDays = max(1, (int) $settings['expires_after_days']);
        $scheduledAt = date('Y-m-d H:i:s', strtotime($now . ' +' . $delay . ' minutes'));
        $expiresAt = date('Y-m-d H:i:s', strtotime($scheduledAt . ' +' . $expiryDays . ' days'));
        $token = $this->newToken();
        $cycle = $this->surveyModel->nextResolutionCycle($ticketId);

        $surveyId = $this->surveyModel->createSurvey(array(
            'ticket_id' => $ticketId,
            'ticket_number' => isset($ticket['ticket_number']) ? (string) $ticket['ticket_number'] : (string) $ticketNumber,
            'customer_id' => !empty($ticket['customer_id']) ? (int) $ticket['customer_id'] : null,
            'customer_company_id' => !empty($ticket['customer_company_id']) ? (int) $ticket['customer_company_id'] : null,
            'assigned_agent_id' => !empty($ticket['assigned_person_id']) ? (int) $ticket['assigned_person_id'] : null,
            'team_id' => !empty($ticket['team_id']) ? (int) $ticket['team_id'] : null,
            'product_id' => !empty($ticket['product_id']) ? (int) $ticket['product_id'] : null,
            'resolution_cycle' => $cycle,
            'token_hash' => $this->hashToken($token),
            'status' => CsatSurveyModel::STATUS_SCHEDULED,
            'eligible_at' => $now,
            'scheduled_at' => $scheduledAt,
            'expires_at' => $expiresAt
        ));

        if ($surveyId <= 0) {
            return $this->surveyModel->getOpenSurveyForTicket($ticketId);
        }

        $survey = $this->surveyModel->getById($surveyId);
        if (!$survey) {
            return null;
        }

        $this->emitCsatEvent(
            'csat.survey_created',
            $survey,
            array('resolution_cycle' => $cycle, 'scheduled_at' => $scheduledAt),
            'CSAT survey created for resolution cycle ' . $cycle . '.'
        );

        $survey['_plain_token'] = $token;

        if ($delay === 0) {
            $this->deliverSurvey($survey, $settings, $token);
            $survey = $this->surveyModel->getById($surveyId);
        }

        return $survey;
    }

    public function onTicketReopened($ticketNumber)
    {
        if (!$this->isReady()) {
            return null;
        }

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        if (!$ticket) {
            return null;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        if ($ticketId <= 0) {
            return null;
        }

        $open = $this->surveyModel->getOpenSurveyForTicket($ticketId);
        if (!$open) {
            return null;
        }

        $moved = $this->surveyModel->transitionStatus(
            (int) $open['id'],
            array(CsatSurveyModel::STATUS_SCHEDULED, CsatSurveyModel::STATUS_SENT),
            CsatSurveyModel::STATUS_CANCELLED,
            array('cancelled_at' => date('Y-m-d H:i:s'))
        );

        if ($moved) {
            $this->emitCsatEvent(
                'csat.cancelled',
                $this->surveyModel->getById((int) $open['id']) ?: $open,
                array('reason' => 'ticket_reopened'),
                'Pending CSAT survey cancelled because the ticket was reopened.'
            );
        }

        return $this->surveyModel->getById((int) $open['id']);
    }

    /**
     * Deliver a due survey. Email failure never prevents portal delivery.
     */
    public function deliverSurvey(array $survey, array $settings = null, $plainToken = null)
    {
        $surveyId = isset($survey['id']) ? (int) $survey['id'] : 0;
        if ($surveyId <= 0) {
            return false;
        }

        if ($settings === null) {
            $settings = $this->settingsModel->getSettings();
        }

        if (
            !empty($settings['email_delivery_enabled'])
            && ($plainToken === null || $plainToken === '')
        ) {
            $plainToken = $this->newToken();
            $this->surveyModel->customerSupportDb()
                ->table('cs_csat_surveys')
                ->where('id', $surveyId)
                ->where('status', CsatSurveyModel::STATUS_SCHEDULED)
                ->update(array(
                    'token' => $this->hashToken($plainToken),
                    'updated_at' => date('Y-m-d H:i:s')
                ));
        }

        $now = date('Y-m-d H:i:s');
        $emailId = null;
        $emailError = null;

        if (!empty($settings['email_delivery_enabled'])) {
            $queued = $this->queueSurveyEmail($survey, $settings, $plainToken);
            if (!empty($queued['success'])) {
                $emailId = isset($queued['email_message_id']) ? (int) $queued['email_message_id'] : null;
            } else {
                $emailError = isset($queued['message']) ? (string) $queued['message'] : 'CSAT email could not be queued.';
            }
        }

        $this->surveyModel->markSendAttempt($surveyId, $emailError, $emailId);

        $extra = array('sent_at' => $now);
        if ($emailId) {
            $extra['email_message_id'] = $emailId;
            $extra['email_error'] = null;
        } elseif ($emailError) {
            $extra['email_error'] = $emailError;
        }

        /*
         * Portal delivery is independent of email. Mark SENT so the customer
         * can rate even when SMTP is down. Retry stays on SCHEDULED only while
         * email is enabled, the queue failed, and attempts remain.
         */
        $keepScheduled = !empty($settings['email_delivery_enabled'])
            && $emailError
            && (int) (isset($survey['send_attempts']) ? $survey['send_attempts'] : 0) + 1 < self::MAX_SEND_ATTEMPTS;

        if ($keepScheduled) {
            return false;
        }

        $moved = $this->surveyModel->transitionStatus(
            $surveyId,
            array(CsatSurveyModel::STATUS_SCHEDULED),
            CsatSurveyModel::STATUS_SENT,
            $extra
        );

        if ($moved) {
            $this->surveyModel->recordEvent(
                $surveyId,
                (int) $survey['ticket_id'],
                'csat.sent',
                array(
                    'email_message_id' => $emailId,
                    'email_error' => $emailError
                )
            );
            $this->surveyModel->insertTicketActivity(
                (int) $survey['ticket_id'],
                'csat.sent',
                $emailError
                    ? 'CSAT survey is available in the portal. Email delivery failed.'
                    : 'CSAT survey sent.',
                array('survey_id' => $surveyId)
            );
        }

        return $moved;
    }

    public function expireSurvey(array $survey)
    {
        $surveyId = isset($survey['id']) ? (int) $survey['id'] : 0;
        if ($surveyId <= 0) {
            return false;
        }

        $moved = $this->surveyModel->transitionStatus(
            $surveyId,
            array(CsatSurveyModel::STATUS_SCHEDULED, CsatSurveyModel::STATUS_SENT),
            CsatSurveyModel::STATUS_EXPIRED,
            array()
        );

        if ($moved) {
            $fresh = $this->surveyModel->getById($surveyId);
            $this->emitCsatEvent(
                'csat.expired',
                $fresh ? $fresh : $survey,
                array(),
                'CSAT survey expired before a response was submitted.'
            );
        }

        return $moved;
    }

    /**
     * Customer submission. Token is optional when the portal already resolved
     * the survey through ticket + customer identity.
     */
    public function submitSurvey($surveyId, $customerId, $rating, $comment, $source, $token = null)
    {
        if (!$this->isReady()) {
            return array('success' => false, 'message' => 'CSAT is not available.');
        }

        $surveyId = (int) $surveyId;
        $customerId = (int) $customerId;
        $rating = (int) $rating;
        $comment = $this->sanitizeComment($comment);
        $source = strtoupper(trim((string) $source));

        if (!in_array($source, array('PORTAL', 'EMAIL', 'TOKEN'), true)) {
            $source = 'PORTAL';
        }

        if ($rating < 1 || $rating > 5) {
            return array('success' => false, 'message' => 'Please choose a rating from 1 to 5 stars.');
        }

        $survey = $this->surveyModel->getById($surveyId);
        if (!$survey) {
            return array('success' => false, 'message' => 'Survey was not found.');
        }

        if ($token !== null && $token !== '') {
            if (!$this->tokenMatches($token, isset($survey['token_hash']) ? $survey['token_hash'] : '')) {
                return array('success' => false, 'message' => 'Survey was not found.');
            }
        }

        if ((int) $survey['customer_id'] !== $customerId || $customerId <= 0) {
            return array('success' => false, 'message' => 'Survey was not found.');
        }

        $now = date('Y-m-d H:i:s');
        $status = isset($survey['status']) ? (string) $survey['status'] : '';

        if ($status === CsatSurveyModel::STATUS_SUBMITTED || $this->surveyModel->getResponseBySurveyId($surveyId)) {
            return array('success' => false, 'message' => 'This survey has already been submitted.');
        }

        if ($status === CsatSurveyModel::STATUS_EXPIRED || (!empty($survey['expires_at']) && $survey['expires_at'] < $now)) {
            return array('success' => false, 'message' => 'This survey has expired.');
        }

        if ($status === CsatSurveyModel::STATUS_CANCELLED) {
            return array('success' => false, 'message' => 'This survey is no longer available.');
        }

        if (!in_array($status, array(CsatSurveyModel::STATUS_SCHEDULED, CsatSurveyModel::STATUS_SENT), true)) {
            return array('success' => false, 'message' => 'This survey is not open for rating.');
        }

        if (!empty($survey['scheduled_at']) && $survey['scheduled_at'] > $now) {
            return array('success' => false, 'message' => 'This survey is not open yet.');
        }

        $settings = $this->settingsModel->getSettings();
        if (empty($settings['comment_enabled'])) {
            $comment = '';
        }

        $classification = $this->classifyRating($rating, $settings);

        $this->surveyModel->customerSupportDb()->transBegin();

        $responseId = $this->surveyModel->insertResponse(array(
            'survey_id' => $surveyId,
            'ticket_id' => (int) $survey['ticket_id'],
            'rating' => $rating,
            'comment' => $comment !== '' ? $comment : null,
            'classification' => $classification,
            'submitted_by_customer_id' => $customerId,
            'source' => $source,
            'submitted_at' => $now
        ));

        if ($responseId <= 0) {
            $this->surveyModel->customerSupportDb()->transRollback();
            return array('success' => false, 'message' => 'This survey has already been submitted.');
        }

        $moved = $this->surveyModel->transitionStatus(
            $surveyId,
            array(CsatSurveyModel::STATUS_SCHEDULED, CsatSurveyModel::STATUS_SENT),
            CsatSurveyModel::STATUS_SUBMITTED,
            array('submitted_at' => $now)
        );

        if (!$moved) {
            $this->surveyModel->customerSupportDb()->transRollback();
            return array('success' => false, 'message' => 'This survey has already been submitted.');
        }

        $lowThreshold = (int) $settings['low_rating_threshold'];
        $followUp = array();
        if ($rating <= $lowThreshold) {
            $followUp['follow_up_status'] = CsatSurveyModel::FOLLOW_OPEN;
            $followUp['follow_up_updated_at'] = $now;
            $this->surveyModel->customerSupportDb()->table('cs_csat_surveys')
                ->where('id', $surveyId)
                ->update($followUp);
        }

        $this->surveyModel->customerSupportDb()->transCommit();

        $fresh = $this->surveyModel->getById($surveyId);
        $target = $fresh ? $fresh : $survey;
        $context = array(
            'survey_id' => $surveyId,
            'rating' => $rating,
            'classification' => $classification,
            'fields' => array(
                'rating' => $rating,
                'csat_classification' => $classification
            )
        );

        $this->emitCsatEvent(
            'csat.survey_submitted',
            $target,
            $context,
            'Customer submitted a CSAT rating of ' . $rating . ' / 5 (' . $classification . ').'
        );

        if ($rating <= $lowThreshold) {
            $this->emitCsatEvent(
                'csat.low_rating',
                $target,
                $context,
                'Low CSAT rating received (' . $rating . ' / 5). Follow-up is open.'
            );
            NotificationService::emit(
                'csat.low_rating',
                isset($target['ticket_number']) ? (string) $target['ticket_number'] : '',
                array(
                    'assigned_agent_id' => isset($target['assigned_agent_id']) ? $target['assigned_agent_id'] : null,
                    'message' => 'Low CSAT rating (' . $rating . '/5) on ' . (isset($target['ticket_number']) ? $target['ticket_number'] : 'a ticket') . '.'
                )
            );
        }

        if ($rating >= (int) $settings['happy_min_rating']) {
            $this->emitCsatEvent(
                'csat.positive_rating',
                $target,
                $context,
                ''
            );
        }

        return array(
            'success' => true,
            'message' => $settings['thank_you_message'],
            'rating' => $rating,
            'classification' => $classification,
            'survey_id' => $surveyId
        );
    }

    public function submitByToken($token, $rating, $comment, $customerId, $source = 'TOKEN')
    {
        $survey = $this->findSurveyByToken($token);
        if (!$survey) {
            return array('success' => false, 'message' => 'Survey was not found.');
        }

        $expectedCustomer = isset($survey['customer_id']) ? (int) $survey['customer_id'] : 0;
        if ($customerId > 0 && $expectedCustomer !== (int) $customerId) {
            return array('success' => false, 'message' => 'Survey was not found.');
        }

        if ($customerId <= 0) {
            $customerId = $expectedCustomer;
        }

        return $this->submitSurvey(
            (int) $survey['id'],
            $customerId,
            $rating,
            $comment,
            $source,
            $token
        );
    }

    public function responseForSurvey($surveyId)
    {
        if (!$this->isReady()) {
            return null;
        }

        return $this->surveyModel->getResponseBySurveyId((int) $surveyId);
    }

    public function findSurveyByToken($token)
    {
        $token = trim((string) $token);
        if ($token === '' || !$this->isReady()) {
            return null;
        }

        return $this->surveyModel->getByTokenHash($this->hashToken($token));
    }

    public function getPortalSurveyState($ticketNumber, $customerId, $portalEnabled = true)
    {
        $empty = array(
            'can_rate' => false,
            'submitted' => false,
            'survey' => null,
            'response' => null
        );

        if (!$this->isReady()) {
            return $empty;
        }

        $settings = $this->settingsModel->getSettings();
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        if (!$ticket) {
            return $empty;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        $customerId = (int) $customerId;
        if ($ticketId <= 0 || $customerId <= 0) {
            return $empty;
        }

        if ((int) (isset($ticket['customer_id']) ? $ticket['customer_id'] : 0) !== $customerId) {
            return $empty;
        }

        $submitted = $this->surveyModel->getSubmittedForTicket($ticketId, $customerId);
        if ($submitted && !empty($submitted['rating'])) {
            return array(
                'can_rate' => false,
                'submitted' => true,
                'survey' => $submitted,
                'response' => array(
                    'rating' => (int) $submitted['rating'],
                    'comment' => isset($submitted['comment']) ? (string) $submitted['comment'] : '',
                    'classification' => isset($submitted['classification']) ? (string) $submitted['classification'] : '',
                    'submitted_at' => isset($submitted['response_submitted_at'])
                        ? $submitted['response_submitted_at']
                        : (isset($submitted['submitted_at']) ? $submitted['submitted_at'] : null)
                ),
                'thank_you_message' => $settings['thank_you_message'],
                'rating_labels' => $settings['rating_labels']
            );
        }

        if (empty($settings['enabled']) || empty($settings['portal_delivery_enabled']) || !$portalEnabled) {
            return $empty;
        }

        $active = $this->surveyModel->getActivePortalSurvey($ticketId, $customerId);
        if (!$active) {
            return $empty;
        }

        return array(
            'can_rate' => true,
            'submitted' => false,
            'survey' => $active,
            'response' => null,
            'comment_enabled' => !empty($settings['comment_enabled']),
            'rating_labels' => $settings['rating_labels']
        );
    }

    public function getTicketCsatSummary($ticketNumber)
    {
        if (!$this->isReady()) {
            return null;
        }

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        if (!$ticket) {
            return null;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        if ($ticketId <= 0) {
            return null;
        }

        $latest = $this->surveyModel->getLatestForTicket($ticketId);
        if (!$latest) {
            return null;
        }

        $response = $this->surveyModel->getResponseBySurveyId((int) $latest['id']);
        $settings = $this->settingsModel->getSettings();

        return array(
            'survey' => $latest,
            'response' => $response,
            'rating_labels' => $settings['rating_labels']
        );
    }

    public function updateFollowUp($surveyId, $status, $note, $actorId)
    {
        if (!$this->isReady()) {
            return false;
        }

        return $this->surveyModel->updateFollowUp($surveyId, $status, $note, $actorId);
    }

    public function classifyRating($rating, array $settings = null)
    {
        $rating = (int) $rating;
        if ($settings === null) {
            $settings = $this->settingsModel->getSettings();
        }

        $happyMin = (int) $settings['happy_min_rating'];
        if ($rating >= $happyMin) {
            return CsatSurveyModel::CLASS_HAPPY;
        }

        if ($rating === 3) {
            return CsatSurveyModel::CLASS_NEUTRAL;
        }

        return CsatSurveyModel::CLASS_UNHAPPY;
    }

    public function hashToken($token)
    {
        return hash('sha256', (string) $token);
    }

    public function newToken()
    {
        return bin2hex(random_bytes(32));
    }

    public function publicSurveyUrl($token, $rating = null)
    {
        $url = site_url('customer-support/csat/' . rawurlencode((string) $token));

        if ($rating !== null) {
            $url .= '?rating=' . (int) $rating;
        }

        return $url;
    }

    protected function ticketIsCustomerFacing(array $ticket)
    {
        if (!empty($ticket['requester_factor_user_id'])) {
            return false;
        }
        if (empty($ticket['customer_id']) || (int) $ticket['customer_id'] <= 0) {
            return false;
        }

        $source = isset($ticket['source']) ? strtolower(trim((string) $ticket['source'])) : '';
        if ($source === 'internal' && empty($ticket['customer_email'])) {
            /*
             * Internal tickets still receive CSAT when a real customer contact
             * is attached. Source itself is not a hard block.
             */
        }

        return true;
    }

    protected function matchesTrigger($rule, $status)
    {
        $resolved = TicketLifecycleService::STATUS_RESOLVED;
        $closed = TicketLifecycleService::STATUS_CLOSED;

        if ($rule === CsatModel::TRIGGER_RESOLVED) {
            return $status === $resolved;
        }

        if ($rule === CsatModel::TRIGGER_CLOSED) {
            return $status === $closed;
        }

        return $status === $resolved || $status === $closed;
    }

    protected function isEligibleTriggerStatus($status)
    {
        return $status === TicketLifecycleService::STATUS_RESOLVED
            || $status === TicketLifecycleService::STATUS_CLOSED;
    }

    protected function isReopen($fromStatus, $toStatus)
    {
        return (
            $fromStatus === TicketLifecycleService::STATUS_RESOLVED
            || $fromStatus === TicketLifecycleService::STATUS_CLOSED
        ) && $toStatus === TicketLifecycleService::STATUS_OPEN;
    }

    protected function normalizeLifecycleStatus($status)
    {
        $status = trim((string) $status);
        $known = array(
            TicketLifecycleService::STATUS_NEW,
            TicketLifecycleService::STATUS_OPEN,
            TicketLifecycleService::STATUS_IN_PROGRESS,
            TicketLifecycleService::STATUS_PENDING_CUSTOMER,
            TicketLifecycleService::STATUS_RESOLVED,
            TicketLifecycleService::STATUS_CLOSED
        );

        foreach ($known as $value) {
            if (strcasecmp($status, $value) === 0) {
                return $value;
            }
        }

        return $status;
    }

    protected function tokenMatches($plain, $hash)
    {
        $expected = (string) $hash;
        $actual = $this->hashToken($plain);

        if (function_exists('hash_equals')) {
            return hash_equals($expected, $actual);
        }

        return $expected === $actual;
    }

    protected function sanitizeComment($comment)
    {
        $comment = trim((string) $comment);
        $comment = str_replace("\0", '', $comment);

        if (function_exists('mb_substr')) {
            $comment = mb_substr($comment, 0, self::COMMENT_MAX);
        } else {
            $comment = substr($comment, 0, self::COMMENT_MAX);
        }

        return $comment;
    }

    protected function queueSurveyEmail(array $survey, array $settings, $plainToken = null)
    {
        try {
            $ticketNumber = isset($survey['ticket_number']) ? (string) $survey['ticket_number'] : '';
            $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
            if (!$ticket || empty($ticket['customer_email']) || !filter_var($ticket['customer_email'], FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'message' => 'Ticket has no valid customer email.');
            }

            if ($plainToken === null || $plainToken === '') {
                return array(
                    'success' => false,
                    'message' => 'CSAT email skipped because the survey token is no longer available.'
                );
            }

            $subject = 'How was your support experience? [#' . $ticketNumber . ']';
            $body = $this->buildEmailBody($ticket, $survey, $settings, $plainToken);

            $email = new EmailChannelService();
            return $email->queueCsatSurveyEmail(
                $ticketNumber,
                (string) $ticket['customer_email'],
                $subject,
                $body
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT email error: ' . $e->getMessage());
            return array('success' => false, 'message' => 'CSAT email could not be queued.');
        }
    }

    protected function buildEmailBody(array $ticket, array $survey, array $settings, $token)
    {
        $ticketNumber = isset($ticket['ticket_number']) ? (string) $ticket['ticket_number'] : '';
        $subject = isset($ticket['subject']) ? (string) $ticket['subject'] : '';
        $labels = isset($settings['rating_labels']) && is_array($settings['rating_labels'])
            ? $settings['rating_labels']
            : CsatModel::defaultRatingLabels();

        $lines = array();
        $lines[] = 'How was your support experience?';
        $lines[] = '';
        $lines[] = 'Ticket: #' . $ticketNumber;
        if ($subject !== '') {
            $lines[] = 'Subject: ' . $subject;
        }
        $lines[] = '';
        $lines[] = 'Please rate your experience (opens a confirmation page):';

        for ($i = 1; $i <= 5; $i++) {
            $label = isset($labels[$i]) ? $labels[$i] : (string) $i;
            $lines[] = $i . ' star' . ($i === 1 ? '' : 's') . ' - ' . $label . ': ' . $this->publicSurveyUrl($token, $i);
        }

        $lines[] = '';
        $lines[] = 'Or open the survey: ' . $this->publicSurveyUrl($token);
        $lines[] = '';
        $lines[] = 'This survey expires on ' . (isset($survey['expires_at']) ? $survey['expires_at'] : '') . '.';

        return implode("\n", $lines);
    }

    protected function emitCsatEvent($eventKey, array $survey, array $payload, $activityDescription = '')
    {
        $surveyId = isset($survey['id']) ? (int) $survey['id'] : 0;
        $ticketId = isset($survey['ticket_id']) ? (int) $survey['ticket_id'] : 0;

        if ($surveyId <= 0 || $ticketId <= 0) {
            return;
        }

        $eventId = $this->surveyModel->recordEvent($surveyId, $ticketId, $eventKey, $payload);
        if ($eventId <= 0) {
            return;
        }

        if ($activityDescription !== '') {
            $this->surveyModel->insertTicketActivity(
                $ticketId,
                $eventKey,
                $activityDescription,
                array_merge(array('survey_id' => $surveyId), $payload)
            );
        }

        $this->dispatchAutomation($eventKey, $survey, $payload);
    }

    protected function dispatchAutomation($eventKey, array $survey, array $context)
    {
        $ticketNumber = isset($survey['ticket_number']) ? (string) $survey['ticket_number'] : '';
        if ($ticketNumber === '') {
            return;
        }

        $payload = array_merge(
            array(
                'ticket_id' => isset($survey['ticket_id']) ? (int) $survey['ticket_id'] : 0,
                'survey_id' => isset($survey['id']) ? (int) $survey['id'] : 0,
                'customer_id' => isset($survey['customer_id']) ? (int) $survey['customer_id'] : null,
                'customer_company_id' => isset($survey['customer_company_id']) ? (int) $survey['customer_company_id'] : null,
                'assigned_agent_id' => isset($survey['assigned_agent_id']) ? (int) $survey['assigned_agent_id'] : null,
                'team_id' => isset($survey['team_id']) ? (int) $survey['team_id'] : null,
                'product_id' => isset($survey['product_id']) ? (int) $survey['product_id'] : null
            ),
            $context
        );

        try {
            AutomationService::dispatch($eventKey, $ticketNumber, $payload);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support CSAT automation error [' . $ticketNumber . ' / ' . $eventKey . ']: ' . $e->getMessage()
            );
        }
    }
}
