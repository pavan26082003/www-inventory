<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Customer Support SLA model.
 *
 * Owns persistence for:
 *   cs_sla_policies
 *   cs_ticket_sla
 *   cs_sla_events
 *
 * PHP 7.4.33 compatible.
 */
class SlaModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_ticket_sla';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    public function __construct()
    {
        parent::__construct();
    }

    protected function requireBrandId()
    {
        $brandId = BrandContext::current()->getBrandId();

        if (!$brandId) {
            throw new \RuntimeException(
                'No Customer Support brand is currently selected.'
            );
        }

        return (int) $brandId;
    }

    public function getCurrentBrandId()
    {
        $brandId = BrandContext::current()->getBrandId();

        return $brandId ? (int) $brandId : null;
    }

    /**
     * Brand policy first, then global fallback.
     */
    public function getActivePolicyForPriority($priority)
    {
        $priority = trim((string) $priority);

        if ($priority === '') {
            return null;
        }

        $brandId = $this->requireBrandId();

        $row = $this->db
            ->table('cs_sla_policies')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('priority', $priority)
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if ($row) {
            return $row;
        }

        $row = $this->db
            ->table('cs_sla_policies')
            ->where('workspace_id IS NULL', null, false)
            ->where('priority', $priority)
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @param array $ticketIds
     * @return array
     */
    public function getTicketSlaForTicketIds(array $ticketIds)
    {
        $ticketIds = array_values(array_unique(array_filter(array_map('intval', $ticketIds))));
        if (empty($ticketIds) || !$this->db->tableExists('cs_ticket_sla')) {
            return array();
        }

        return $this->db->table('cs_ticket_sla ts')
            ->select(
                'ts.*, p.name AS policy_name, p.priority AS policy_priority, '
                . 'p.first_response_minutes, p.resolution_minutes, p.escalation_minutes',
                false
            )
            ->join('cs_sla_policies p', 'p.id = ts.sla_policy_id AND p.deleted_at IS NULL', 'left')
            ->whereIn('ts.ticket_id', $ticketIds)
            ->get()
            ->getResultArray();
    }


    /**
     * @param array $ticketIds
     * @return array ticket id => true when a pause is still open
     */
    public function getOpenPauseTicketIds(array $ticketIds)
    {
        $ticketIds = array_values(array_unique(array_filter(array_map('intval', $ticketIds))));
        if (empty($ticketIds) || !$this->db->tableExists('cs_sla_events')) {
            return array();
        }

        $events = $this->db->table('cs_sla_events')
            ->select('ticket_id, event_type')
            ->whereIn('ticket_id', $ticketIds)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $open = array();
        foreach ($events as $event) {
            $ticketId = (int) $event['ticket_id'];
            $type = isset($event['event_type']) ? (string) $event['event_type'] : '';
            if ($type === 'SLA_PAUSED') {
                $open[$ticketId] = true;
            } elseif ($type === 'SLA_RESUMED') {
                $open[$ticketId] = false;
            }
        }

        $paused = array();
        foreach ($open as $ticketId => $isOpen) {
            if ($isOpen) {
                $paused[$ticketId] = true;
            }
        }

        return $paused;
    }


    public function getTicketSlaByTicketId($ticketId)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0) {
            return null;
        }

        $row = $this->db
            ->table('cs_ticket_sla ts')
            ->select(
                'ts.*, '
                . 'p.name AS policy_name, '
                . 'p.priority AS policy_priority, '
                . 'p.first_response_minutes, '
                . 'p.resolution_minutes, '
                . 'p.escalation_minutes, '
                . 'p.business_hours_json',
                false
            )
            ->join(
                'cs_sla_policies p',
                'p.id = ts.sla_policy_id AND p.deleted_at IS NULL',
                'left'
            )
            ->where('ts.ticket_id', $ticketId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function createTicketSla(array $data)
    {
        $inserted = $this->db
            ->table('cs_ticket_sla')
            ->insert($data);

        if (!$inserted) {
            $error = $this->db->error();

            throw new \RuntimeException(
                'Unable to create ticket SLA. '
                . (isset($error['message']) ? $error['message'] : '')
            );
        }

        return (int) $this->db->insertID();
    }

    public function updateTicketSla($ticketSlaId, array $data)
    {
        $ticketSlaId = (int) $ticketSlaId;

        if ($ticketSlaId <= 0) {
            return false;
        }

        return (bool) $this->db
            ->table('cs_ticket_sla')
            ->where('id', $ticketSlaId)
            ->update($data);
    }

    public function updateTicketSlaFields($ticketId, array $data)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0) {
            return false;
        }

        $brandId = $this->requireBrandId();

        return (bool) $this->db
            ->table('cs_tickets')
            ->where('id', $ticketId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->update($data);
    }

    public function insertSlaEvent(
        $ticketId,
        $ticketSlaId,
        $eventType,
        array $metadata = array(),
        $eventAt = null
    ) {
        $ticketId = (int) $ticketId;
        $ticketSlaId = $ticketSlaId !== null
            ? (int) $ticketSlaId
            : null;
        $eventType = trim((string) $eventType);

        if ($ticketId <= 0 || $eventType === '') {
            return false;
        }

        $metadataJson = null;

        if (!empty($metadata)) {
            $encoded = json_encode(
                $metadata,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            if ($encoded !== false) {
                $metadataJson = $encoded;
            }
        }

        return (bool) $this->db
            ->table('cs_sla_events')
            ->insert(
                array(
                    'workspace_id' => $this->requireWorkspaceId(),
                    'ticket_id' => $ticketId,
                    'ticket_sla_id' => $ticketSlaId,
                    'event_type' => $eventType,
                    'event_at' => $eventAt ?: date('Y-m-d H:i:s'),
                    'metadata_json' => $metadataJson,
                    'created_at' => date('Y-m-d H:i:s')
                )
            );
    }

    public function getSlaEvents($ticketId)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0) {
            return array();
        }

        return $this->db
            ->table('cs_sla_events')
            ->where('ticket_id', $ticketId)
            ->orderBy('event_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function eventExists($ticketId, $eventType)
    {
        $ticketId = (int) $ticketId;
        $eventType = trim((string) $eventType);

        if ($ticketId <= 0 || $eventType === '') {
            return false;
        }

        return $this->db
            ->table('cs_sla_events')
            ->where('ticket_id', $ticketId)
            ->where('event_type', $eventType)
            ->countAllResults() > 0;
    }

    public function getLatestEvent($ticketId, $eventType)
    {
        $ticketId = (int) $ticketId;
        $eventType = trim((string) $eventType);

        if ($ticketId <= 0 || $eventType === '') {
            return null;
        }

        $row = $this->db
            ->table('cs_sla_events')
            ->where('ticket_id', $ticketId)
            ->where('event_type', $eventType)
            ->orderBy('event_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Return the latest unmatched pause event, if any.
     */
    public function getOpenPauseEvent($ticketId)
    {
        $events = $this->getSlaEvents($ticketId);
        $openPause = null;

        foreach ($events as $event) {
            $type = isset($event['event_type'])
                ? (string) $event['event_type']
                : '';

            if ($type === 'SLA_PAUSED') {
                $openPause = $event;
            } elseif ($type === 'SLA_RESUMED') {
                $openPause = null;
            }
        }

        return $openPause;
    }

    /**
     * Completed pause duration only. Open/current pause is intentionally not
     * included because deadlines are extended when the SLA resumes.
     */
    public function getCompletedPauseSeconds($ticketId)
    {
        $events = $this->getSlaEvents($ticketId);
        $pausedAt = null;
        $seconds = 0;

        foreach ($events as $event) {
            $type = isset($event['event_type'])
                ? (string) $event['event_type']
                : '';
            $eventAt = isset($event['event_at'])
                ? strtotime((string) $event['event_at'])
                : false;

            if (!$eventAt) {
                continue;
            }

            if ($type === 'SLA_PAUSED') {
                $pausedAt = $eventAt;
            } elseif ($type === 'SLA_RESUMED' && $pausedAt !== null) {
                $seconds += max(0, $eventAt - $pausedAt);
                $pausedAt = null;
            }
        }

        return (int) $seconds;
    }

    public function getEarliestPublicAgentReply($ticketId)
    {
        $ticketId = (int) $ticketId;

        if ($ticketId <= 0) {
            return null;
        }

        $row = $this->db
            ->table('cs_ticket_messages')
            ->select('id, created_at')
            ->where('ticket_id', $ticketId)
            ->where('sender_type', 'Agent')
            ->where('is_internal', 0)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function insertTicketActivity(
        $ticketId,
        $activityType,
        $description,
        array $metadata = array(),
        $createdAt = null
    ) {
        $ticketId = (int) $ticketId;
        $activityType = trim((string) $activityType);

        if ($ticketId <= 0 || $activityType === '') {
            return false;
        }

        $metadataJson = null;

        if (!empty($metadata)) {
            $encoded = json_encode(
                $metadata,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            if ($encoded !== false) {
                $metadataJson = $encoded;
            }
        }

        return (bool) $this->db
            ->table('cs_ticket_activity')
            ->insert(
                array(
                    'workspace_id' => $this->requireWorkspaceId(),
                    'ticket_id' => $ticketId,
                    'actor_person_id' => null,
                    'activity_type' => $activityType,
                    'description' => trim((string) $description),
                    'metadata_json' => $metadataJson,
                    'created_at' => $createdAt ?: date('Y-m-d H:i:s')
                )
            );
    }
}
