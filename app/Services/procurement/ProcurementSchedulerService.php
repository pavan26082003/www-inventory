<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement_Database;

/**
 * Scheduler orchestration: locks, run logs, brand timezone, job dispatch.
 * Jobs are flag-gated per brand. Never auto-applies ratings.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementSchedulerService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var ProcurementBrandCapabilityResolver */
    private $caps;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
        $this->caps = new ProcurementBrandCapabilityResolver();
    }

    /**
     * Discover brand ids that have company settings (no hardcoding).
     * @return int[]
     */
    public function discoverBrandIds()
    {
        $ids = array();
        try {
            $rows = $this->db->table('proc_company_settings')->select('brand_id')->get()->getResultArray();
            foreach ($rows as $row) {
                $id = (int) ($row['brand_id'] ?? 0);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            $rows = $this->db->table('proc_pm_purchase_orders')->select('brand_id')->distinct()->get()->getResultArray();
            foreach ($rows as $row) {
                $id = (int) ($row['brand_id'] ?? 0);
                if ($id > 0) {
                    $ids[$id] = $id;
                }
            }
        } catch (\Throwable $e) {
        }
        $list = array_values($ids);
        sort($list);
        return $list;
    }

    /**
     * Run all scheduler jobs (optionally scoped to one brand / job).
     *
     * @param array $options brand_id, job_name, owner_token, lock_ttl_seconds
     */
    public function run(array $options = array())
    {
        $owner = (string) ($options['owner_token'] ?? ('sched_' . substr(sha1(uniqid((string) mt_rand(), true)), 0, 16)));
        $ttl = max(30, (int) ($options['lock_ttl_seconds'] ?? 300));
        $onlyBrand = !empty($options['brand_id']) ? (int) $options['brand_id'] : 0;
        $onlyJob = trim((string) ($options['job_name'] ?? ''));

        $brands = $onlyBrand > 0 ? array($onlyBrand) : $this->discoverBrandIds();
        $jobs = $onlyJob !== '' ? array($onlyJob) : array(
            'delivery_reminders',
            'prn_dispute_sla',
            'advance_ack_followup',
        );

        $summary = array(
            'success' => true,
            'brands' => 0,
            'jobs' => 0,
            'processed' => 0,
            'errors' => 0,
            'skipped_locks' => 0,
            'results' => array(),
        );

        foreach ($brands as $brandId) {
            $summary['brands']++;
            foreach ($jobs as $jobName) {
                $lockKey = 'procurement:' . $jobName;
                $acquired = $this->acquireLock($lockKey, $brandId, $owner, $ttl);
                if (empty($acquired['success'])) {
                    $summary['skipped_locks']++;
                    $summary['results'][] = array(
                        'brand_id' => $brandId,
                        'job_name' => $jobName,
                        'skipped' => true,
                        'message' => (string) ($acquired['message'] ?? 'lock held'),
                    );
                    continue;
                }

                $runId = $this->startRun($brandId, $jobName);
                $jobResult = array('processed' => 0, 'sent' => 0, 'errors' => 0, 'skipped' => false);
                try {
                    $jobResult = $this->dispatchJob($jobName, $brandId, $options);
                    $summary['jobs']++;
                    $summary['processed'] += (int) ($jobResult['processed'] ?? 0);
                    $summary['errors'] += (int) ($jobResult['errors'] ?? 0);
                    $this->finishRun($runId, !empty($jobResult['success']) ? 'completed' : 'failed', $jobResult);
                } catch (\Throwable $e) {
                    $summary['errors']++;
                    $this->finishRun($runId, 'failed', array(
                        'processed' => 0,
                        'errors' => 1,
                        'message' => $e->getMessage(),
                    ));
                    $jobResult = array('success' => false, 'message' => $e->getMessage());
                }

                $this->releaseLock($lockKey, $brandId, $owner);
                $summary['results'][] = array_merge(array(
                    'brand_id' => $brandId,
                    'job_name' => $jobName,
                    'run_id' => $runId,
                ), $jobResult);
            }
        }

        return $summary;
    }

    public function acquireLock($lockKey, $brandId, $ownerToken, $ttlSeconds = 300)
    {
        $lockKey = substr(trim((string) $lockKey), 0, 120);
        $brandId = (int) $brandId;
        $ownerToken = substr(trim((string) $ownerToken), 0, 64);
        $ttlSeconds = max(30, (int) $ttlSeconds);
        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + $ttlSeconds);

        // Clear expired locks for this key/brand.
        try {
            $this->db->table('proc_pm_scheduler_locks')
                ->where('lock_key', $lockKey)
                ->where('brand_id', $brandId)
                ->where('expires_at <', $now)
                ->delete();
        } catch (\Throwable $e) {
        }

        $existing = $this->db->table('proc_pm_scheduler_locks')
            ->where('lock_key', $lockKey)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();

        if (!empty($existing)) {
            if ((string) ($existing['owner_token'] ?? '') === $ownerToken) {
                $this->db->table('proc_pm_scheduler_locks')->where('id', (int) $existing['id'])->update(array(
                    'expires_at' => $expires,
                ));
                return array('success' => true, 'renewed' => true);
            }
            return array('success' => false, 'message' => 'Lock held by another owner until ' . (string) ($existing['expires_at'] ?? ''));
        }

        try {
            $this->db->table('proc_pm_scheduler_locks')->insert(array(
                'lock_key' => $lockKey,
                'brand_id' => $brandId,
                'owner_token' => $ownerToken,
                'acquired_at' => $now,
                'expires_at' => $expires,
            ));
            return array('success' => true, 'acquired' => true);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to acquire lock: ' . $e->getMessage());
        }
    }

    public function releaseLock($lockKey, $brandId, $ownerToken)
    {
        try {
            $this->db->table('proc_pm_scheduler_locks')
                ->where('lock_key', (string) $lockKey)
                ->where('brand_id', (int) $brandId)
                ->where('owner_token', (string) $ownerToken)
                ->delete();
            return array('success' => true);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    private function dispatchJob($jobName, $brandId, array $options)
    {
        $brandId = (int) $brandId;
        $caps = $this->caps->forBrand($brandId, 0);
        $tz = (string) ($caps['timezone'] ?? '+05:30');

        if ($jobName === 'delivery_reminders') {
            $reminder = new ProcurementDeliveryReminderService();
            $result = $reminder->processBrand($brandId, $options);
            $result['timezone'] = $tz;
            if (!isset($result['success'])) {
                $result['success'] = true;
            }
            return $result;
        }

        if ($jobName === 'prn_dispute_sla') {
            return $this->processPrnDisputeSla($brandId, $tz);
        }

        if ($jobName === 'advance_ack_followup') {
            return $this->processAdvanceAckFollowup($brandId, $tz);
        }

        return array('success' => false, 'message' => 'Unknown job: ' . $jobName, 'processed' => 0, 'errors' => 1);
    }

    /**
     * Flag-gated: notify Procurement when dispute SLA is overdue. No rating changes.
     */
    private function processPrnDisputeSla($brandId, $tz)
    {
        if (!$this->caps->isWorkflowEnabled($brandId, 'wf_prn_dispute_enabled')) {
            return array('success' => true, 'skipped' => true, 'processed' => 0, 'sent' => 0, 'timezone' => $tz);
        }

        $now = date('Y-m-d H:i:s');
        $rows = $this->db->table('proc_pm_purchase_returns')
            ->where('brand_id', $brandId)
            ->whereIn('dispute_status', array('procurement_review_required', 'clarification_requested', 'disputed', 'escalated'))
            ->where('sla_due_at <', $now)
            ->where('sla_due_at >', '1970-01-01 00:00:00')
            ->get(200)
            ->getResultArray();

        $processed = 0;
        $sent = 0;
        foreach ($rows as $row) {
            $processed++;
            $returnId = (int) ($row['id'] ?? 0);
            $idempotency = 'prn_sla:' . $brandId . ':' . $returnId . ':' . date('Y-m-d', strtotime((string) $row['sla_due_at']));
            if ($this->dedupeExists($idempotency)) {
                continue;
            }
            $this->insertDedupe($brandId, 'prn_dispute_sla', 'purchase_return', $returnId, 'sla_overdue', $idempotency);
            $sent++;
        }

        return array('success' => true, 'processed' => $processed, 'sent' => $sent, 'errors' => 0, 'timezone' => $tz);
    }

    /**
     * Flag-gated: follow up vendor ack pending (current open advances only — not historical backfill).
     */
    private function processAdvanceAckFollowup($brandId, $tz)
    {
        if (!$this->caps->isWorkflowEnabled($brandId, 'wf_advance_payment_enabled')) {
            return array('success' => true, 'skipped' => true, 'processed' => 0, 'sent' => 0, 'timezone' => $tz);
        }

        $rows = $this->db->table('proc_pm_advance_payments')
            ->where('brand_id', $brandId)
            ->where('status', 'vendor_ack_pending')
            ->where('proof_sent_to_vendor_at >', '1970-01-01 00:00:00')
            ->get(200)
            ->getResultArray();

        $processed = 0;
        $sent = 0;
        foreach ($rows as $row) {
            $processed++;
            $advId = (int) ($row['id'] ?? 0);
            $sentAt = (string) ($row['proof_sent_to_vendor_at'] ?? '');
            if ($sentAt === '') {
                continue;
            }
            // Only nudge if proof sent >= 3 days ago.
            if (strtotime($sentAt) > strtotime('-3 days')) {
                continue;
            }
            $idempotency = 'adv_ack:' . $brandId . ':' . $advId . ':' . date('Y-m-d', strtotime($sentAt));
            if ($this->dedupeExists($idempotency)) {
                continue;
            }
            $this->insertDedupe($brandId, 'advance_ack_followup', 'advance_payment', $advId, 'ack_pending', $idempotency);
            $sent++;
        }

        return array('success' => true, 'processed' => $processed, 'sent' => $sent, 'errors' => 0, 'timezone' => $tz);
    }

    private function dedupeExists($idempotencyKey)
    {
        $row = $this->db->table('proc_pm_notification_dedupe')
            ->where('idempotency_key', (string) $idempotencyKey)
            ->get(1)
            ->getRowArray();
        return !empty($row);
    }

    private function insertDedupe($brandId, $eventKey, $entityType, $entityId, $levelKey, $idempotencyKey)
    {
        try {
            $this->db->table('proc_pm_notification_dedupe')->insert(array(
                'brand_id' => (int) $brandId,
                'event_key' => (string) $eventKey,
                'entity_type' => (string) $entityType,
                'entity_id' => (int) $entityId,
                'level_key' => (string) $levelKey,
                'anchor_date' => date('Y-m-d'),
                'pending_qty' => null,
                'idempotency_key' => (string) $idempotencyKey,
                'sent_at' => date('Y-m-d H:i:s'),
                'retry_count' => 0,
                'last_error' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    private function startRun($brandId, $jobName)
    {
        $caps = $this->caps->forBrand((int) $brandId, 0);
        $this->db->table('proc_pm_scheduler_runs')->insert(array(
            'brand_id' => (int) $brandId,
            'job_name' => (string) $jobName,
            'run_status' => 'running',
            'started_at' => date('Y-m-d H:i:s'),
            'finished_at' => null,
            'processed_count' => 0,
            'error_count' => 0,
            'message' => null,
            'timezone' => (string) ($caps['timezone'] ?? '+05:30'),
        ));
        return (int) $this->db->insertID();
    }

    private function finishRun($runId, $status, array $jobResult)
    {
        $runId = (int) $runId;
        if ($runId <= 0) {
            return;
        }
        $msg = (string) ($jobResult['message'] ?? '');
        if ($msg === '' && !empty($jobResult['skipped'])) {
            $msg = 'skipped';
        }
        $this->db->table('proc_pm_scheduler_runs')->where('id', $runId)->update(array(
            'run_status' => (string) $status,
            'finished_at' => date('Y-m-d H:i:s'),
            'processed_count' => (int) ($jobResult['processed'] ?? 0),
            'error_count' => (int) ($jobResult['errors'] ?? 0),
            'message' => $msg !== '' ? $msg : json_encode(array(
                'sent' => (int) ($jobResult['sent'] ?? 0),
                'skipped' => !empty($jobResult['skipped']) ? 1 : 0,
            )),
        ));
    }
}
