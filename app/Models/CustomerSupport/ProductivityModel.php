<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 17 followers, mentions, read state, favorites and recents.
 *
 * PHP 7.4.33 compatible.
 */
class ProductivityModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_ticket_followers';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function __construct()
    {
        parent::__construct();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_ticket_followers')
            && $this->db->tableExists('cs_ticket_mentions')
            && $this->db->tableExists('cs_ticket_read_state')
            && $this->db->tableExists('cs_user_favorites')
            && $this->db->tableExists('cs_recent_items');
    }

    public function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isFollowing($ticketId, $personId)
    {
        if (!$this->isReady()) {
            return false;
        }

        $row = $this->db->table('cs_ticket_followers')
            ->where('ticket_id', (int) $ticketId)
            ->where('person_id', (int) $personId)
            ->get()
            ->getRowArray();

        return !empty($row);
    }

    public function listFollowerPersonIds($ticketId)
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->db->table('cs_ticket_followers')
            ->select('person_id')
            ->where('ticket_id', (int) $ticketId)
            ->get()
            ->getResultArray();

        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['person_id'];
        }

        return $ids;
    }

    public function follow($ticketId, $personId, $actorId)
    {
        if ($this->isFollowing($ticketId, $personId)) {
            return true;
        }

        $this->db->table('cs_ticket_followers')->insert(array(
            'ticket_id' => (int) $ticketId,
            'person_id' => (int) $personId,
            'created_by' => $actorId !== null ? (string) $actorId : null,
            'created_at' => date('Y-m-d H:i:s')
        ));

        return true;
    }

    public function unfollow($ticketId, $personId)
    {
        $this->db->table('cs_ticket_followers')
            ->where('ticket_id', (int) $ticketId)
            ->where('person_id', (int) $personId)
            ->delete();
    }

    public function insertMention(array $row)
    {
        $this->db->table('cs_ticket_mentions')->insert($row);
        return (int) $this->db->insertID();
    }

    public function listMentionsForPerson($personId, $limit = 40)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_ticket_mentions m')
            ->select(
                'm.id, m.ticket_id, m.ticket_number, m.message_id, m.created_at,'
                . ' m.mentioned_by_person_id, t.subject, t.status, t.priority,'
                . ' actor.display_name AS mentioned_by_name'
            )
            ->join('cs_tickets t', 't.id = m.ticket_id', 'left')
            ->join('cs_people actor', 'actor.id = m.mentioned_by_person_id', 'left')
            ->where('m.mentioned_person_id', (int) $personId)
            ->orderBy('m.created_at', 'DESC')
            ->limit((int) $limit);

        $brandId = $this->brandId();
        if ($brandId > 0) {
            $builder->groupStart()
                ->where('t.workspace_id', $brandId)
                ->orWhere('t.workspace_id IS NULL', null, false)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    public function upsertReadState($ticketId, $personId, $messageId = null)
    {
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('cs_ticket_read_state')
            ->where('ticket_id', (int) $ticketId)
            ->where('person_id', (int) $personId)
            ->get()
            ->getRowArray();

        $fields = array(
            'last_read_at' => $now,
            'last_seen_message_id' => $messageId !== null ? (int) $messageId : null
        );

        if ($existing) {
            $this->db->table('cs_ticket_read_state')
                ->where('id', (int) $existing['id'])
                ->update($fields);
            return;
        }

        $fields['ticket_id'] = (int) $ticketId;
        $fields['person_id'] = (int) $personId;
        $this->db->table('cs_ticket_read_state')->insert($fields);
    }

    /**
     * @param array $ticketIds
     * @param int $personId
     * @return array
     */
    public function mapReadStates(array $ticketIds, $personId)
    {
        $ticketIds = array_values(array_unique(array_filter(array_map('intval', $ticketIds))));
        if (empty($ticketIds) || !$this->isReady()) {
            return array();
        }

        $rows = $this->db->table('cs_ticket_read_state')
            ->whereIn('ticket_id', $ticketIds)
            ->where('person_id', (int) $personId)
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $map[(int) $row['ticket_id']] = $row;
        }

        return $map;
    }


    /**
     * Latest public sender for each ticket.
     *
     * @param array $ticketIds
     * @return array
     */
    public function mapLastPublicSenderTypes(array $ticketIds)
    {
        $ticketIds = array_values(array_unique(array_filter(array_map('intval', $ticketIds))));
        if (empty($ticketIds) || !$this->db->tableExists('cs_ticket_messages')) {
            return array();
        }

        $rows = $this->db->table('cs_ticket_messages')
            ->select('ticket_id, sender_type, id')
            ->whereIn('ticket_id', $ticketIds)
            ->where('is_internal', 0)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $ticketId = (int) $row['ticket_id'];
            if (!isset($map[$ticketId])) {
                $map[$ticketId] = isset($row['sender_type']) ? (string) $row['sender_type'] : '';
            }
        }

        return $map;
    }


    public function getReadState($ticketId, $personId)
    {
        if (!$this->isReady()) {
            return null;
        }

        return $this->db->table('cs_ticket_read_state')
            ->where('ticket_id', (int) $ticketId)
            ->where('person_id', (int) $personId)
            ->get()
            ->getRowArray();
    }

    public function listFavorites($personId, $itemType)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_user_favorites')
            ->where('person_id', (int) $personId)
            ->where('item_type', (string) $itemType)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function isFavorite($personId, $itemType, $itemId)
    {
        if (!$this->isReady()) {
            return false;
        }

        $row = $this->db->table('cs_user_favorites')
            ->where('person_id', (int) $personId)
            ->where('item_type', (string) $itemType)
            ->where('item_id', (int) $itemId)
            ->get()
            ->getRowArray();

        return !empty($row);
    }

    public function toggleFavorite($personId, $itemType, $itemId)
    {
        if ($this->isFavorite($personId, $itemType, $itemId)) {
            $this->db->table('cs_user_favorites')
                ->where('person_id', (int) $personId)
                ->where('item_type', (string) $itemType)
                ->where('item_id', (int) $itemId)
                ->delete();
            return false;
        }

        $this->db->table('cs_user_favorites')->insert(array(
            'person_id' => (int) $personId,
            'item_type' => (string) $itemType,
            'item_id' => (int) $itemId,
            'created_at' => date('Y-m-d H:i:s')
        ));

        return true;
    }

    public function recordRecent($personId, $itemType, $itemId, $label, $targetUrl)
    {
        if (!$this->isReady() || (int) $personId <= 0) {
            return;
        }

        $this->db->table('cs_recent_items')->insert(array(
            'person_id' => (int) $personId,
            'item_type' => (string) $itemType,
            'item_id' => (string) $itemId,
            'label' => $label !== null ? (string) $label : null,
            'target_url' => $targetUrl !== null ? (string) $targetUrl : null,
            'viewed_at' => date('Y-m-d H:i:s')
        ));

        $rows = $this->db->table('cs_recent_items')
            ->select('id')
            ->where('person_id', (int) $personId)
            ->where('item_type', (string) $itemType)
            ->orderBy('viewed_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        if (count($rows) > 40) {
            $keep = array();
            foreach (array_slice($rows, 0, 40) as $row) {
                $keep[] = (int) $row['id'];
            }

            $this->db->table('cs_recent_items')
                ->where('person_id', (int) $personId)
                ->where('item_type', (string) $itemType)
                ->whereNotIn('id', $keep)
                ->delete();
        }
    }

    public function listRecent($personId, $itemType, $limit = 12)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_recent_items')
            ->where('person_id', (int) $personId)
            ->where('item_type', (string) $itemType)
            ->orderBy('viewed_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->getResultArray();
    }

    public function listAssignedTickets($personId, $limit = 25)
    {
        if (!$this->db->tableExists('cs_tickets') || (int) $personId <= 0) {
            return array();
        }

        $builder = $this->db->table('cs_tickets t')
            ->select(
                't.id, t.ticket_number, t.subject, t.status, t.priority, t.updated_at,'
                . ' t.assigned_person_id, t.team_id, t.customer_id,'
                . ' m.sla_state, m.next_response_due_at, m.resolution_due_at'
            )
            ->join('cs_ticket_sla_metrics m', 'm.ticket_id = t.id', 'left')
            ->where('t.assigned_person_id', (int) $personId)
            ->where('t.deleted_at IS NULL', null, false)
            ->orderBy('t.updated_at', 'DESC')
            ->limit((int) $limit);

        $brandId = $this->brandId();
        if ($brandId > 0) {
            $builder->where('t.workspace_id', $brandId);
        }

        return $builder->get()->getResultArray();
    }

    public function listFollowedTickets($personId, $limit = 20)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_ticket_followers f')
            ->select(
                't.id, t.ticket_number, t.subject, t.status, t.priority, t.updated_at,'
                . ' t.assigned_person_id'
            )
            ->join('cs_tickets t', 't.id = f.ticket_id', 'inner')
            ->where('f.person_id', (int) $personId)
            ->where('t.deleted_at IS NULL', null, false)
            ->orderBy('t.updated_at', 'DESC')
            ->limit((int) $limit);

        $brandId = $this->brandId();
        if ($brandId > 0) {
            $builder->where('t.workspace_id', $brandId);
        }

        return $builder->get()->getResultArray();
    }

    public function lastPublicSenderType($ticketId)
    {
        if (!$this->db->tableExists('cs_ticket_messages')) {
            return '';
        }

        $row = $this->db->table('cs_ticket_messages')
            ->select('sender_type')
            ->where('ticket_id', (int) $ticketId)
            ->where('is_internal', 0)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row && isset($row['sender_type']) ? (string) $row['sender_type'] : '';
    }

    public function lastMessagePreview($ticketId, $internalOnly = false)
    {
        if (!$this->db->tableExists('cs_ticket_messages')) {
            return '';
        }

        $builder = $this->db->table('cs_ticket_messages')
            ->select('body, message')
            ->where('ticket_id', (int) $ticketId)
            ->orderBy('id', 'DESC')
            ->limit(1);

        if ($internalOnly) {
            $builder->where('is_internal', 1);
        }

        $row = $builder->get()->getRowArray();
        if (!$row) {
            return '';
        }

        $text = isset($row['body']) && $row['body'] !== ''
            ? (string) $row['body']
            : (isset($row['message']) ? (string) $row['message'] : '');

        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
        if (strlen($text) > 140) {
            $text = substr($text, 0, 137) . '...';
        }

        return $text;
    }
}
