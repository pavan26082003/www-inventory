<?php

namespace App\Models\CustomerSupport;

/**
 * Atomic item-level processing claims with leases.
 *
 * Used for:
 * - inbound_uid     (mailbox + IMAP UID before ticket creation)
 * - automation_event (ticket + rule + event + occurrence)
 *
 * PHP 7.4.33 compatible. No tenant_id.
 */
class ProcessingClaimModel extends CustomerSupportBaseModel
{
    const STATUS_PROCESSING = 'Processing';
    const STATUS_COMPLETED = 'Completed';
    const STATUS_FAILED = 'Failed';

    const TYPE_INBOUND_UID = 'inbound_uid';
    const TYPE_AUTOMATION_EVENT = 'automation_event';

    /** Default lease: 5 minutes */
    const DEFAULT_LEASE_SECONDS = 300;

    protected $table = 'cs_processing_claims';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @return bool
     */
    public function isReady()
    {
        return $this->db->tableExists('cs_processing_claims');
    }

    /**
     * Atomically claim a resource. Returns claim row on success, null if skipped.
     *
     * @param int $brandId
     * @param string $resourceType
     * @param string $resourceKey
     * @param string $workerToken
     * @param int $leaseSeconds
     * @param int|null $ticketId
     * @return array|null
     */
    public function tryClaim($brandId, $resourceType, $resourceKey, $workerToken, $leaseSeconds = null, $ticketId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException('Processing claim table is not installed.');
        }

        $brandId = (int) $brandId;
        $resourceType = trim((string) $resourceType);
        $resourceKey = trim((string) $resourceKey);
        $workerToken = trim((string) $workerToken);
        $leaseSeconds = $leaseSeconds !== null ? max(30, (int) $leaseSeconds) : self::DEFAULT_LEASE_SECONDS;
        $ticketId = $ticketId !== null && (int) $ticketId > 0 ? (int) $ticketId : null;

        if ($brandId <= 0 || $resourceType === '' || $resourceKey === '' || $workerToken === '') {
            return null;
        }

        if (strlen($resourceKey) > 190) {
            $resourceKey = substr($resourceKey, 0, 190);
        }

        $now = date('Y-m-d H:i:s');
        $leaseExpires = date('Y-m-d H:i:s', time() + $leaseSeconds);

        $payload = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'resource_type' => $resourceType,
            'resource_key' => $resourceKey,
            'ticket_id' => $ticketId,
            'worker_token' => $workerToken,
            'status' => self::STATUS_PROCESSING,
            'claimed_at' => $now,
            'lease_expires_at' => $leaseExpires,
            'completed_at' => null,
            'attempt_count' => 1,
            'last_error' => null,
            'created_at' => $now,
            'updated_at' => $now
        );

        try {
            $inserted = $this->db->table('cs_processing_claims')->insert($payload);
            $error = $this->db->error();
            $code = isset($error['code']) ? (int) $error['code'] : 0;
            if ($inserted !== false && $code === 0) {
                $payload['id'] = (int) $this->db->insertID();
                return $payload;
            }
            if ($code !== 1062 && stripos(isset($error['message']) ? $error['message'] : '', 'Duplicate') === false) {
                $message = isset($error['message']) && $error['message'] !== ''
                    ? (string) $error['message']
                    : 'Unable to create processing claim.';
                throw new \RuntimeException($message, $code);
            }
        } catch (\Throwable $e) {
            if (!$this->isDuplicateKeyError($e)) {
                throw $e;
            }
        }

        /*
         * Reclaim only expired Processing or Failed rows. Never Completed.
         * attempt_count = attempt_count + 1 requires a raw SET fragment.
         */
        $sql = 'UPDATE `cs_processing_claims`
                SET `support_brand_id` = ?,
                    `ticket_id` = ?,
                    `worker_token` = ?,
                    `status` = ?,
                    `claimed_at` = ?,
                    `lease_expires_at` = ?,
                    `completed_at` = NULL,
                    `attempt_count` = `attempt_count` + 1,
                    `last_error` = NULL,
                    `updated_at` = ?
                WHERE `resource_type` = ?
                  AND `resource_key` = ?
                  AND (
                        (`status` = ? AND `lease_expires_at` < ?)
                     OR `status` = ?
                  )';

        $this->db->query($sql, array(
            $brandId,
            $ticketId,
            $workerToken,
            self::STATUS_PROCESSING,
            $now,
            $leaseExpires,
            $now,
            $resourceType,
            $resourceKey,
            self::STATUS_PROCESSING,
            $now,
            self::STATUS_FAILED
        ));

        if ($this->db->affectedRows() < 1) {
            return null;
        }

        return $this->findByResource($resourceType, $resourceKey);
    }

    /**
     * @param string $resourceType
     * @param string $resourceKey
     * @return array|null
     */
    public function findByResource($resourceType, $resourceKey)
    {
        if (!$this->isReady()) {
            return null;
        }

        $row = $this->db
            ->table('cs_processing_claims')
            ->where('resource_type', trim((string) $resourceType))
            ->where('resource_key', trim((string) $resourceKey))
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @param string $resourceType
     * @param string $resourceKey
     * @param string $workerToken
     * @param int|null $ticketId
     * @return bool
     */
    public function completeClaim($resourceType, $resourceKey, $workerToken, $ticketId = null)
    {
        if (!$this->isReady()) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $payload = array(
            'status' => self::STATUS_COMPLETED,
            'completed_at' => $now,
            'updated_at' => $now,
            'last_error' => null
        );
        if ($ticketId !== null && (int) $ticketId > 0) {
            $payload['ticket_id'] = (int) $ticketId;
        }

        $this->db
            ->table('cs_processing_claims')
            ->where('resource_type', trim((string) $resourceType))
            ->where('resource_key', trim((string) $resourceKey))
            ->where('worker_token', trim((string) $workerToken))
            ->where('status', self::STATUS_PROCESSING)
            ->update($payload);

        return $this->db->affectedRows() > 0;
    }

    /**
     * Mark failed but keep row so lease/retry semantics apply.
     *
     * @param string $resourceType
     * @param string $resourceKey
     * @param string $workerToken
     * @param string $error
     * @return bool
     */
    public function failClaim($resourceType, $resourceKey, $workerToken, $error = '')
    {
        if (!$this->isReady()) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db
            ->table('cs_processing_claims')
            ->where('resource_type', trim((string) $resourceType))
            ->where('resource_key', trim((string) $resourceKey))
            ->where('worker_token', trim((string) $workerToken))
            ->where('status', self::STATUS_PROCESSING)
            ->update(array(
                'status' => self::STATUS_FAILED,
                'completed_at' => $now,
                'lease_expires_at' => $now,
                'last_error' => $this->sanitizeError($error),
                'updated_at' => $now
            ));

        return $this->db->affectedRows() > 0;
    }

    /**
     * Release an in-flight claim owned by this worker so another worker may retry.
     * Prefer failClaim for permanent failure; use release for intentional abort.
     *
     * @param string $resourceType
     * @param string $resourceKey
     * @param string $workerToken
     * @return bool
     */
    public function releaseClaim($resourceType, $resourceKey, $workerToken)
    {
        return $this->failClaim($resourceType, $resourceKey, $workerToken, 'Released for retry.');
    }

    /**
     * Internal diagnostic: active automation Processing claim for a ticket.
     * Does not change ticket.status.
     *
     * @param int $ticketId
     * @return array|null
     */
    public function getActiveAutomationClaimForTicket($ticketId)
    {
        if (!$this->isReady()) {
            return null;
        }

        $ticketId = (int) $ticketId;
        if ($ticketId <= 0) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $row = $this->db
            ->table('cs_processing_claims')
            ->where('resource_type', self::TYPE_AUTOMATION_EVENT)
            ->where('ticket_id', $ticketId)
            ->where('status', self::STATUS_PROCESSING)
            ->where('lease_expires_at >=', $now)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Build inbound UID resource key.
     *
     * @param int $mailboxId
     * @param int $uid
     * @return string
     */
    public static function inboundUidKey($mailboxId, $uid)
    {
        return 'mailbox:' . (int) $mailboxId . ':uid:' . (int) $uid;
    }

    /**
     * Build automation occurrence resource key.
     *
     * @param int $ticketId
     * @param int $ruleId
     * @param string $eventKey
     * @param string $occurrenceKey
     * @return string
     */
    public static function automationEventKey($ticketId, $ruleId, $eventKey, $occurrenceKey)
    {
        $raw = (int) $ticketId . ':' . (int) $ruleId . ':' . trim((string) $eventKey) . ':' . trim((string) $occurrenceKey);
        if (strlen($raw) <= 190) {
            return $raw;
        }

        return substr($raw, 0, 150) . ':' . substr(hash('sha256', $raw), 0, 32);
    }

    /**
     * @param \Throwable $error
     * @return bool
     */
    protected function isDuplicateKeyError($error)
    {
        $codes = array();
        $messages = array();
        $current = $error;
        while ($current instanceof \Throwable) {
            $codes[] = (int) $current->getCode();
            $messages[] = (string) $current->getMessage();
            $current = $current->getPrevious();
        }

        $text = implode(' ', $messages);
        return in_array(1062, $codes, true) || stripos($text, 'Duplicate entry') !== false;
    }

    /**
     * @param string $error
     * @return string|null
     */
    protected function sanitizeError($error)
    {
        $error = trim((string) $error);
        if ($error === '') {
            return null;
        }
        $error = preg_replace('/(?i)(password|passwd|pwd|secret|token|credential)\s*[:=]\s*\S+/', '$1=[redacted]', $error);
        if (strlen($error) > 500) {
            $error = substr($error, 0, 497) . '...';
        }
        return $error;
    }
}
