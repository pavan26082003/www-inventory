<?php

namespace App\Services\Dms\Processing;

/**
 * MySQL 5.7-compatible processing queue (no SKIP LOCKED / no Redis).
 * PHP 7.4.33 compatible.
 */
class DmsQueueService
{
    /** @var DmsProcessingDb */
    protected $h;

    public function __construct(DmsProcessingDb $helper = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
    }

    /**
     * @param string $jobType
     * @param array  $payload
     * @return array
     */
    public function enqueue($jobType, array $payload = array())
    {
        if (!$this->h->tableExists('dms_processing_queue')) {
            return array('success' => false, 'message' => 'Processing queue is not installed.', 'code' => 'QUEUE_MISSING');
        }
        $now = $this->h->now();
        $maxAttempts = (int) $this->h->cfg('queue_max_attempts', 5);
        $row = $this->h->filterColumns('dms_processing_queue', array(
            'job_type' => (string) $jobType,
            'document_id' => isset($payload['document_id']) ? (int) $payload['document_id'] : null,
            'version_id' => isset($payload['version_id']) ? (int) $payload['version_id'] : null,
            'ingestion_job_id' => isset($payload['ingestion_job_id']) ? (int) $payload['ingestion_job_id'] : null,
            'company_id' => isset($payload['company_id']) ? (int) $payload['company_id'] : null,
            'brand_id' => isset($payload['brand_id']) ? (int) $payload['brand_id'] : null,
            'branch_id' => isset($payload['branch_id']) ? (int) $payload['branch_id'] : null,
            'priority' => isset($payload['priority']) ? (int) $payload['priority'] : 100,
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => isset($payload['max_attempts']) ? (int) $payload['max_attempts'] : $maxAttempts,
            'available_at' => isset($payload['available_at']) ? (string) $payload['available_at'] : $now,
            'payload' => $this->h->jsonEncode(isset($payload['payload']) ? $payload['payload'] : $payload),
            'created_by' => isset($payload['created_by']) ? (int) $payload['created_by'] : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        try {
            $this->h->db()->table('dms_processing_queue')->insert($row);
            return array('success' => true, 'job_id' => (int) $this->h->db()->insertID());
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::enqueue failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to queue processing job.', 'code' => 'QUEUE_ENQUEUE_FAILED');
        }
    }

    /**
     * Atomic claim compatible with MySQL 5.7.
     *
     * @param string $workerToken
     * @return array|null
     */
    public function claimNext($workerToken)
    {
        if (!$this->h->tableExists('dms_processing_queue')) {
            return null;
        }
        $workerToken = substr(preg_replace('/[^a-zA-Z0-9_\-:]/', '', (string) $workerToken), 0, 80);
        if ($workerToken === '') {
            $workerToken = 'worker_' . substr(sha1(uniqid('', true)), 0, 12);
        }

        $this->recoverAbandoned();

        $now = $this->h->now();
        try {
            $candidate = $this->h->db()->query(
                "SELECT id FROM dms_processing_queue
                 WHERE status IN ('pending','retrying')
                   AND (available_at IS NULL OR available_at <= ?)
                   AND (locked_at IS NULL OR locked_at < DATE_SUB(?, INTERVAL ? MINUTE))
                 ORDER BY priority ASC, id ASC
                 LIMIT 1",
                array($now, $now, (int) $this->h->cfg('queue_lock_minutes', 20))
            )->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::claimNext select failed: ' . $e->getMessage());
            return null;
        }
        if (empty($candidate['id'])) {
            return null;
        }
        $id = (int) $candidate['id'];
        try {
            $this->h->db()->table('dms_processing_queue')
                ->where('id', $id)
                ->whereIn('status', array('pending', 'retrying'))
                ->update(array(
                    'status' => 'running',
                    'locked_by' => $workerToken,
                    'locked_at' => $now,
                    'heartbeat_at' => $now,
                    'started_at' => $now,
                    'attempts' => $this->h->db()->query('SELECT attempts FROM dms_processing_queue WHERE id = ?', array($id))->getRowArray()['attempts'] + 1,
                    'updated_at' => $now,
                ));
            // Re-read with ownership check (race-safe enough for single-writer claim pattern)
            $claimed = $this->h->db()->table('dms_processing_queue')
                ->where('id', $id)
                ->where('locked_by', $workerToken)
                ->where('status', 'running')
                ->get()
                ->getRowArray();
            if (empty($claimed)) {
                return null;
            }
            $claimed['payload_decoded'] = $this->h->jsonDecode($claimed['payload'] ?? '{}', array());
            return $claimed;
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::claimNext update failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Safer claim: UPDATE with attempt increment via expression.
     *
     * @param string $workerToken
     * @return array|null
     */
    public function claimNextSafe($workerToken)
    {
        if (!$this->h->tableExists('dms_processing_queue')) {
            return null;
        }
        $this->recoverAbandoned();
        $workerToken = substr(preg_replace('/[^a-zA-Z0-9_\-:]/', '', (string) $workerToken), 0, 80);
        if ($workerToken === '') {
            $workerToken = 'worker_' . substr(sha1(uniqid('', true)), 0, 12);
        }
        $now = $this->h->now();
        $lockMinutes = (int) $this->h->cfg('queue_lock_minutes', 20);
        try {
            $row = $this->h->db()->query(
                "SELECT id, attempts FROM dms_processing_queue
                 WHERE status IN ('pending','retrying')
                   AND (available_at IS NULL OR available_at <= ?)
                 ORDER BY priority ASC, id ASC
                 LIMIT 1",
                array($now)
            )->getRowArray();
            if (empty($row['id'])) {
                return null;
            }
            $id = (int) $row['id'];
            $attempts = (int) ($row['attempts'] ?? 0) + 1;
            try {
                $this->h->db()->query(
                    "UPDATE dms_processing_queue
                     SET status = 'running', locked_by = ?, locked_at = ?, heartbeat_at = ?, started_at = ?, attempts = ?, updated_at = ?
                     WHERE id = ?
                       AND status IN ('pending','retrying')",
                    array($workerToken, $now, $now, $now, $attempts, $now, $id)
                );
            } catch (\Throwable $e) {
                $this->h->db()->query(
                    "UPDATE dms_processing_queue
                     SET status = 'running', locked_by = ?, locked_at = ?, started_at = ?, attempts = ?, updated_at = ?
                     WHERE id = ?
                       AND status IN ('pending','retrying')",
                    array($workerToken, $now, $now, $attempts, $now, $id)
                );
            }
            if ($this->h->db()->affectedRows() < 1) {
                return null;
            }
            $claimed = $this->h->db()->table('dms_processing_queue')->where('id', $id)->get()->getRowArray();
            if (empty($claimed)) {
                return null;
            }
            $claimed['payload_decoded'] = $this->h->jsonDecode($claimed['payload'] ?? '{}', array());
            return $claimed;
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::claimNextSafe failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @param int    $jobId
     * @param array  $summary
     * @return bool
     */
    public function complete($jobId, array $summary = array())
    {
        $now = $this->h->now();
        try {
            $this->h->db()->table('dms_processing_queue')->where('id', (int) $jobId)->update(array(
                'status' => 'completed',
                'completed_at' => $now,
                'locked_at' => null,
                'locked_by' => null,
                'result_summary' => $this->h->jsonEncode($summary),
                'safe_error_message' => null,
                'error_code' => null,
                'updated_at' => $now,
            ));
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::complete failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param int    $jobId
     * @param string $errorCode
     * @param string $safeMessage
     * @param bool   $retryable
     * @return bool
     */
    public function fail($jobId, $errorCode, $safeMessage, $retryable = true)
    {
        if (!$this->h->tableExists('dms_processing_queue')) {
            return false;
        }
        $jobId = (int) $jobId;
        $now = $this->h->now();
        $safeMessage = $this->h->safeError($safeMessage, 'Processing failed.');
        try {
            $job = $this->h->db()->table('dms_processing_queue')->where('id', $jobId)->get()->getRowArray();
            if (empty($job)) {
                return false;
            }
            $attempts = (int) ($job['attempts'] ?? 0);
            $max = (int) ($job['max_attempts'] ?? $this->h->cfg('queue_max_attempts', 5));
            $status = 'failed';
            $availableAt = null;
            if ($retryable && $attempts < $max) {
                $status = 'retrying';
                $delay = min(3600, (int) pow(2, max(0, $attempts - 1)) * 30);
                $availableAt = date('Y-m-d H:i:s', time() + $delay);
            }
            $this->h->db()->table('dms_processing_queue')->where('id', $jobId)->update(array(
                'status' => $status,
                'failed_at' => $now,
                'locked_at' => null,
                'locked_by' => null,
                'error_code' => substr((string) $errorCode, 0, 80),
                'safe_error_message' => substr($safeMessage, 0, 500),
                'available_at' => $availableAt,
                'updated_at' => $now,
            ));
            if ($this->h->tableExists('dms_processing_failures')) {
                $this->h->db()->table('dms_processing_failures')->insert($this->h->filterColumns('dms_processing_failures', array(
                    'queue_job_id' => $jobId,
                    'document_id' => isset($job['document_id']) ? (int) $job['document_id'] : null,
                    'version_id' => isset($job['version_id']) ? (int) $job['version_id'] : null,
                    'job_type' => (string) ($job['job_type'] ?? ''),
                    'error_code' => substr((string) $errorCode, 0, 80),
                    'safe_error_message' => substr($safeMessage, 0, 500),
                    'retryable' => $retryable ? 1 : 0,
                    'technical_log_ref' => 'job_' . $jobId,
                    'created_at' => $now,
                )));
            }
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::fail failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param int $jobId
     * @return array
     */
    public function retry($jobId)
    {
        $now = $this->h->now();
        try {
            $this->h->db()->table('dms_processing_queue')->where('id', (int) $jobId)->update(array(
                'status' => 'retrying',
                'available_at' => $now,
                'locked_at' => null,
                'locked_by' => null,
                'error_code' => null,
                'safe_error_message' => null,
                'updated_at' => $now,
            ));
            return array('success' => true, 'message' => 'Job queued for retry.');
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::retry failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to retry job.');
        }
    }

    /**
     * @param int $jobId
     * @return array
     */
    public function cancel($jobId)
    {
        $now = $this->h->now();
        try {
            $this->h->db()->table('dms_processing_queue')->where('id', (int) $jobId)
                ->whereIn('status', array('pending', 'retrying', 'running', 'scanner_unavailable'))
                ->update(array(
                    'status' => 'cancelled',
                    'locked_at' => null,
                    'locked_by' => null,
                    'updated_at' => $now,
                    'completed_at' => $now,
                ));
            return array('success' => true, 'message' => 'Job cancelled.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to cancel job.');
        }
    }

    /**
     * Recover abandoned locks.
     *
     * @return int
     */
    public function recoverAbandoned()
    {
        if (!$this->h->tableExists('dms_processing_queue')) {
            return 0;
        }
        $minutes = (int) $this->h->cfg('queue_lock_minutes', 20);
        $now = $this->h->now();
        try {
            // Prefer heartbeat_at when present; fall back to locked_at.
            $this->h->db()->query(
                "UPDATE dms_processing_queue
                 SET status = 'retrying', locked_at = NULL, locked_by = NULL, heartbeat_at = NULL, available_at = ?, updated_at = ?
                 WHERE status = 'running'
                   AND locked_at IS NOT NULL
                   AND COALESCE(heartbeat_at, locked_at) < DATE_SUB(?, INTERVAL ? MINUTE)",
                array($now, $now, $now, $minutes)
            );
            return (int) $this->h->db()->affectedRows();
        } catch (\Throwable $e) {
            // Older schemas without heartbeat_at.
            try {
                $this->h->db()->query(
                    "UPDATE dms_processing_queue
                     SET status = 'retrying', locked_at = NULL, locked_by = NULL, available_at = ?, updated_at = ?
                     WHERE status = 'running'
                       AND locked_at IS NOT NULL
                       AND locked_at < DATE_SUB(?, INTERVAL ? MINUTE)",
                    array($now, $now, $now, $minutes)
                );
                return (int) $this->h->db()->affectedRows();
            } catch (\Throwable $e2) {
                log_message('error', 'DmsQueueService::recoverAbandoned failed: ' . $e2->getMessage());
                return 0;
            }
        }
    }

    /**
     * Touch worker heartbeat for a claimed job.
     *
     * @param int    $jobId
     * @param string $workerToken
     * @return bool
     */
    public function heartbeat($jobId, $workerToken)
    {
        $jobId = (int) $jobId;
        $workerToken = trim((string) $workerToken);
        if ($jobId <= 0 || $workerToken === '') {
            return false;
        }
        $now = $this->h->now();
        try {
            $this->h->db()->query(
                "UPDATE dms_processing_queue
                 SET heartbeat_at = ?, updated_at = ?
                 WHERE id = ? AND locked_by = ? AND status = 'running'",
                array($now, $now, $jobId, $workerToken)
            );
            return $this->h->db()->affectedRows() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Cancel sibling pending jobs for an ingestion pipeline.
     *
     * @param int $ingestionJobId
     * @return void
     */
    public function cancelPendingForIngestion($ingestionJobId)
    {
        $ingestionJobId = (int) $ingestionJobId;
        if ($ingestionJobId <= 0) {
            return;
        }
        $now = $this->h->now();
        try {
            $this->h->db()->table('dms_processing_queue')
                ->where('ingestion_job_id', $ingestionJobId)
                ->whereIn('status', array('pending', 'retrying'))
                ->update(array(
                    'status' => 'cancelled',
                    'updated_at' => $now,
                    'completed_at' => $now,
                ));
        } catch (\Throwable $e) {
            log_message('error', 'DmsQueueService::cancelPendingForIngestion failed: ' . $e->getMessage());
        }
    }
}
