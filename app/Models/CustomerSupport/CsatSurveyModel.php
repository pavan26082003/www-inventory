<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 15 CSAT surveys, responses and internal events.
 *
 * PHP 7.4.33 compatible.
 */
class CsatSurveyModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_csat_surveys';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const STATUS_SCHEDULED = 'SCHEDULED';
    const STATUS_SENT = 'SENT';
    const STATUS_SUBMITTED = 'SUBMITTED';
    const STATUS_EXPIRED = 'EXPIRED';
    const STATUS_CANCELLED = 'CANCELLED';

    const CLASS_HAPPY = 'HAPPY';
    const CLASS_NEUTRAL = 'NEUTRAL';
    const CLASS_UNHAPPY = 'UNHAPPY';

    const FOLLOW_OPEN = 'OPEN';
    const FOLLOW_IN_PROGRESS = 'IN_PROGRESS';
    const FOLLOW_COMPLETED = 'COMPLETED';

    public function __construct()
    {
        parent::__construct();
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_csat_surveys')
            && $this->db->tableExists('cs_csat_responses')
            && $this->db->tableExists('cs_csat_events');
    }

    public function createSurvey(array $data)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');

        $payload = array(
            'support_brand_id' => $this->brandId(),
            'ticket_id' => (int) $data['ticket_id'],
            'ticket_number' => (string) $data['ticket_number'],
            'customer_id' => !empty($data['customer_id']) ? (int) $data['customer_id'] : null,
            'customer_company_id' => !empty($data['customer_company_id']) ? (int) $data['customer_company_id'] : null,
            'assigned_agent_id' => !empty($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null,
            'team_id' => !empty($data['team_id']) ? (int) $data['team_id'] : null,
            'product_id' => !empty($data['product_id']) ? (int) $data['product_id'] : null,
            'resolution_cycle' => max(1, (int) $data['resolution_cycle']),
            'token' => (string) $data['token_hash'],
            'status' => isset($data['status']) ? (string) $data['status'] : self::STATUS_SCHEDULED,
            'eligible_at' => (string) $data['eligible_at'],
            'scheduled_at' => (string) $data['scheduled_at'],
            'sent_at' => isset($data['sent_at']) ? $data['sent_at'] : null,
            'expires_at' => (string) $data['expires_at'],
            'created_at' => $now,
            'updated_at' => $now
        );

        try {
            $this->db->table('cs_csat_surveys')->insert($payload);
            return (int) $this->db->insertID();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getById($id)
    {
        $id = (int) $id;

        if ($id <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_csat_surveys')
            ->where('id', $id)
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        return $this->normalizeSurvey($row);
    }

    public function getByTokenHash($tokenHash)
    {
        $tokenHash = strtolower(trim((string) $tokenHash));

        if ($tokenHash === '' || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_csat_surveys')
            ->where('token', $tokenHash)
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        return $this->normalizeSurvey($row);
    }

    public function getOpenSurveyForTicket($ticketId)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_csat_surveys')
            ->where('ticket_id', $ticketId)
            ->where('workspace_id', $this->brandId())
            ->whereIn('status', array(self::STATUS_SCHEDULED, self::STATUS_SENT))
            ->orderBy('resolution_cycle', 'DESC')
            ->get()
            ->getRowArray();

        return $this->normalizeSurvey($row ?: null);
    }

    public function getLatestForTicket($ticketId)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_csat_surveys')
            ->where('ticket_id', $ticketId)
            ->where('workspace_id', $this->brandId())
            ->orderBy('resolution_cycle', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $this->normalizeSurvey($row ?: null);
    }

    public function nextResolutionCycle($ticketId)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0 || !$this->isReady()) {
            return 1;
        }

        $row = $this->db->table('cs_csat_surveys')
            ->selectMax('resolution_cycle', 'max_cycle')
            ->where('ticket_id', $ticketId)
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        $max = isset($row['max_cycle']) ? (int) $row['max_cycle'] : 0;

        return $max + 1;
    }

    public function getActivePortalSurvey($ticketId, $customerId)
    {
        $ticketId = (int) $ticketId;
        $customerId = (int) $customerId;
        $now = date('Y-m-d H:i:s');

        if ($ticketId <= 0 || $customerId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_csat_surveys')
            ->where('ticket_id', $ticketId)
            ->where('customer_id', $customerId)
            ->where('workspace_id', $this->brandId())
            ->whereIn('status', array(self::STATUS_SCHEDULED, self::STATUS_SENT))
            ->where('scheduled_at <=', $now)
            ->where('expires_at >=', $now)
            ->orderBy('resolution_cycle', 'DESC')
            ->get()
            ->getRowArray();

        return $this->normalizeSurvey($row ?: null);
    }

    public function getSubmittedForTicket($ticketId, $customerId = 0)
    {
        $ticketId = (int) $ticketId;
        $customerId = (int) $customerId;

        if ($ticketId <= 0 || !$this->isReady()) {
            return null;
        }

        $builder = $this->db->table('cs_csat_surveys s')
            ->select('s.*, r.rating, r.feedback AS comment, r.classification, r.source, r.submitted_at AS response_submitted_at')
            ->join('cs_csat_responses r', 'r.survey_id = s.id', 'left')
            ->where('s.ticket_id', $ticketId)
            ->where('s.workspace_id', $this->brandId())
            ->where('s.status', self::STATUS_SUBMITTED)
            ->orderBy('s.resolution_cycle', 'DESC')
            ->orderBy('s.id', 'DESC');

        if ($customerId > 0) {
            $builder->where('s.customer_id', $customerId);
        }

        $row = $builder->get()->getRowArray();

        return $this->normalizeSurvey($row ?: null);
    }

    public function getResponseBySurveyId($surveyId)
    {
        $surveyId = (int) $surveyId;

        if ($surveyId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_csat_responses')
            ->where('survey_id', $surveyId)
            ->get()
            ->getRowArray();

        return $this->normalizeResponse($row);
    }

    /**
     * Atomic status change. Returns true only when the row actually moved.
     */
    public function transitionStatus($surveyId, array $fromStatuses, $toStatus, array $extra = array())
    {
        $surveyId = (int) $surveyId;
        $toStatus = strtoupper(trim((string) $toStatus));

        if ($surveyId <= 0 || $toStatus === '' || empty($fromStatuses) || !$this->isReady()) {
            return false;
        }

        $extra['status'] = $toStatus;
        $extra['updated_at'] = date('Y-m-d H:i:s');

        $this->db->table('cs_csat_surveys')
            ->where('id', $surveyId)
            ->where('workspace_id', $this->brandId())
            ->whereIn('status', $fromStatuses)
            ->update($extra);

        return $this->db->affectedRows() > 0;
    }

    public function markSendAttempt($surveyId, $error = null, $emailMessageId = null)
    {
        $surveyId = (int) $surveyId;

        if ($surveyId <= 0 || !$this->isReady()) {
            return false;
        }

        $builder = $this->db->table('cs_csat_surveys')
            ->where('id', $surveyId)
            ->where('workspace_id', $this->brandId())
            ->set('send_attempts', 'send_attempts + 1', false)
            ->set('last_send_attempt_at', date('Y-m-d H:i:s'))
            ->set('updated_at', date('Y-m-d H:i:s'));

        if ($error !== null) {
            $builder->set('email_error', $this->clip((string) $error, 500));
        } else {
            $builder->set('email_error', null);
        }

        if ($emailMessageId) {
            $builder->set('email_message_id', (int) $emailMessageId);
        }

        $builder->update();

        return $this->db->affectedRows() >= 0;
    }

    public function insertResponse(array $data)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');

        $payload = array(
            'survey_id' => (int) $data['survey_id'],
            'ticket_id' => (int) $data['ticket_id'],
            'rating' => (int) $data['rating'],
            'feedback' => isset($data['comment']) ? $data['comment'] : null,
            'classification' => (string) $data['classification'],
            'submitted_by_customer_id' => !empty($data['submitted_by_customer_id'])
                ? (int) $data['submitted_by_customer_id']
                : null,
            'source' => isset($data['source']) ? (string) $data['source'] : 'PORTAL',
            'submitted_at' => isset($data['submitted_at']) ? (string) $data['submitted_at'] : $now,
            'created_at' => $now
        );

        try {
            $this->db->table('cs_csat_responses')->insert($payload);
            return (int) $this->db->insertID();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function recordEvent($surveyId, $ticketId, $eventKey, array $payload = array())
    {
        $surveyId = (int) $surveyId;
        $ticketId = (int) $ticketId;
        $eventKey = trim((string) $eventKey);

        if ($surveyId <= 0 || $ticketId <= 0 || $eventKey === '' || !$this->isReady()) {
            return 0;
        }

        $existing = $this->db->table('cs_csat_events')
            ->where('survey_id', $surveyId)
            ->where('event_key', $eventKey)
            ->countAllResults();

        if ($existing > 0) {
            return 0;
        }

        $json = null;
        if (!empty($payload)) {
            $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded !== false) {
                $json = $encoded;
            }
        }

        $this->db->table('cs_csat_events')->insert(array(
            'support_brand_id' => $this->brandId(),
            'survey_id' => $surveyId,
            'ticket_id' => $ticketId,
            'event_key' => $eventKey,
            'payload_json' => $json,
            'created_at' => date('Y-m-d H:i:s')
        ));

        return (int) $this->db->insertID();
    }

    public function hasEvent($surveyId, $eventKey)
    {
        $surveyId = (int) $surveyId;
        $eventKey = trim((string) $eventKey);

        if ($surveyId <= 0 || $eventKey === '' || !$this->isReady()) {
            return false;
        }

        return $this->db->table('cs_csat_events')
            ->where('survey_id', $surveyId)
            ->where('event_key', $eventKey)
            ->countAllResults() > 0;
    }

    public function insertTicketActivity($ticketId, $activityType, $description, array $metadata = array())
    {
        $ticketId = (int) $ticketId;
        $activityType = trim((string) $activityType);

        if ($ticketId <= 0 || $activityType === '' || !$this->db->tableExists('cs_ticket_activity')) {
            return false;
        }

        $metadataJson = null;
        if (!empty($metadata)) {
            $encoded = json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded !== false) {
                $metadataJson = $encoded;
            }
        }

        return (bool) $this->db->table('cs_ticket_activity')->insert(array(
            'support_brand_id' => $this->brandId(),
            'ticket_id' => $ticketId,
            'actor_person_id' => null,
            'activity_type' => $activityType,
            'description' => trim((string) $description),
            'metadata_json' => $metadataJson,
            'created_at' => date('Y-m-d H:i:s')
        ));
    }

    public function listDueForDelivery($limit = 50)
    {
        $limit = max(1, min(200, (int) $limit));
        $now = date('Y-m-d H:i:s');

        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_csat_surveys')
            ->where('workspace_id', $this->brandId())
            ->where('status', self::STATUS_SCHEDULED)
            ->where('scheduled_at <=', $now)
            ->where('expires_at >=', $now)
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function listDueForExpiry($limit = 50)
    {
        $limit = max(1, min(200, (int) $limit));
        $now = date('Y-m-d H:i:s');

        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_csat_surveys')
            ->where('workspace_id', $this->brandId())
            ->whereIn('status', array(self::STATUS_SCHEDULED, self::STATUS_SENT))
            ->where('expires_at <', $now)
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function updateFollowUp($surveyId, $status, $note, $actorId)
    {
        $surveyId = (int) $surveyId;
        $status = strtoupper(trim((string) $status));

        if ($surveyId <= 0 || !$this->isReady()) {
            return false;
        }

        if (!in_array($status, array(self::FOLLOW_OPEN, self::FOLLOW_IN_PROGRESS, self::FOLLOW_COMPLETED), true)) {
            return false;
        }

        return (bool) $this->db->table('cs_csat_surveys')
            ->where('id', $surveyId)
            ->where('workspace_id', $this->brandId())
            ->update(array(
                'follow_up_status' => $status,
                'follow_up_note' => $this->clip((string) $note, 2000),
                'follow_up_updated_by' => $actorId !== null ? (string) $actorId : null,
                'follow_up_updated_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    protected function normalizeSurvey($row)
    {
        if (!$row) {
            return null;
        }

        if (empty($row['token_hash']) && !empty($row['token'])) {
            $row['token_hash'] = $row['token'];
        }

        if (!isset($row['comment']) && isset($row['feedback'])) {
            $row['comment'] = $row['feedback'];
        }

        return $row;
    }

    protected function normalizeResponse($row)
    {
        if (!$row) {
            return null;
        }

        if (!isset($row['comment']) && isset($row['feedback'])) {
            $row['comment'] = $row['feedback'];
        }

        return $row;
    }

    protected function clip($value, $max)
    {
        $value = trim((string) $value);

        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, (int) $max);
        }

        return substr($value, 0, (int) $max);
    }
}
