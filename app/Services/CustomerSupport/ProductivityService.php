<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\NotificationModel;
use App\Models\CustomerSupport\ProductivityModel;

/**
 * Build 17 My Work helpers. Reuses ticket authorization; does not list tickets.
 *
 * PHP 7.4.33 compatible.
 */
class ProductivityService
{
    /** @var ProductivityModel */
    protected $model;

    /** @var NotificationModel */
    protected $people;

    /** @var AuthorizationService */
    protected $authorization;

    public function __construct()
    {
        $this->model = new ProductivityModel();
        $this->people = new NotificationModel();
        $this->authorization = new AuthorizationService();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function currentPerson()
    {
        $context = $this->authorization->getCurrentContext();
        return isset($context['person']) && is_array($context['person'])
            ? $context['person']
            : null;
    }

    public function followTicket($ticketNumber, $personId, $actorId)
    {
        if (!$this->authorization->canAccessTicket($ticketNumber)) {
            throw new \RuntimeException('You are not authorized to follow this ticket.');
        }

        $ticket = (new TicketService())->getTicketById($ticketNumber);
        if (empty($ticket) || empty($ticket['internal_id'])) {
            throw new \RuntimeException('Ticket not found.');
        }

        $this->model->follow((int) $ticket['internal_id'], (int) $personId, $actorId);

        NotificationService::emit(
            'ticket.followed',
            (string) $ticketNumber,
            array(
                'exclude_person_id' => (int) $personId,
                'actor_person_id' => (int) $personId,
                'actor_factor_user_id' => $actorId,
                'message' => 'Someone started following ' . $ticketNumber . '.'
            )
        );

        return true;
    }

    public function unfollowTicket($ticketNumber, $personId)
    {
        $ticket = (new TicketService())->getTicketById($ticketNumber);
        if (empty($ticket) || empty($ticket['internal_id'])) {
            return false;
        }

        $this->model->unfollow((int) $ticket['internal_id'], (int) $personId);
        return true;
    }

    public function isFollowing($ticketNumber, $personId)
    {
        $ticket = (new TicketService())->getTicketById($ticketNumber);
        if (empty($ticket) || empty($ticket['internal_id'])) {
            return false;
        }

        return $this->model->isFollowing((int) $ticket['internal_id'], (int) $personId);
    }

    public function markTicketRead($ticketNumber, $personId)
    {
        if (!$this->authorization->canAccessTicket($ticketNumber)) {
            return false;
        }

        $ticket = (new TicketService())->getTicketById($ticketNumber);
        if (empty($ticket) || empty($ticket['internal_id'])) {
            return false;
        }

        $this->model->upsertReadState((int) $ticket['internal_id'], (int) $personId);
        $this->model->recordRecent(
            (int) $personId,
            'ticket',
            (string) $ticketNumber,
            isset($ticket['subject']) ? (string) $ticket['subject'] : $ticketNumber,
            site_url('customer-support/tickets/' . rawurlencode($ticketNumber))
        );

        return true;
    }

    public function toggleFavorite($personId, $itemType, $itemId)
    {
        $itemType = $itemType === 'macro' ? 'macro' : 'saved_view';
        return $this->model->toggleFavorite((int) $personId, $itemType, (int) $itemId);
    }

    public function workspace($personId)
    {
        $assigned = $this->authorizedTickets($this->model->listAssignedTickets($personId, 40));
        $following = $this->authorizedTickets($this->model->listFollowedTickets($personId, 20));
        $mentions = $this->model->listMentionsForPerson($personId, 20);

        $unread = array();
        $waiting = array();
        $slaRisk = array();
        $assignedIds = array();
        foreach ($assigned as $ticket) {
            if (!empty($ticket['id'])) {
                $assignedIds[] = (int) $ticket['id'];
            }
        }
        $readStates = $this->model->mapReadStates($assignedIds, $personId);
        $senders = $this->model->mapLastPublicSenderTypes($assignedIds);

        foreach ($assigned as $ticket) {
            $ticketId = (int) $ticket['id'];
            $read = isset($readStates[$ticketId]) ? $readStates[$ticketId] : null;
            $updated = isset($ticket['updated_at']) ? strtotime((string) $ticket['updated_at']) : 0;
            $lastRead = $read && !empty($read['last_read_at']) ? strtotime((string) $read['last_read_at']) : 0;

            if ($updated > 0 && $updated > $lastRead) {
                $unread[] = $ticket;
            }

            $sender = isset($senders[$ticketId]) ? (string) $senders[$ticketId] : '';
            if (strcasecmp($sender, 'Customer') === 0) {
                $waiting[] = $ticket;
            }

            $state = isset($ticket['sla_state']) ? strtoupper((string) $ticket['sla_state']) : '';
            if ($state === 'AT_RISK' || $state === 'BREACHED') {
                $slaRisk[] = $ticket;
            }
        }

        return array(
            'queue' => array_slice($assigned, 0, 20),
            'unread' => array_slice($unread, 0, 15),
            'waiting' => array_slice($waiting, 0, 15),
            'sla_risk' => array_slice($slaRisk, 0, 15),
            'mentions' => $mentions,
            'following' => $following,
            'recent' => $this->model->listRecent($personId, 'ticket', 10),
            'favorite_views' => $this->hydrateFavorites($personId, 'saved_view'),
            'favorite_macros' => $this->hydrateFavorites($personId, 'macro'),
            'recent_macros' => $this->recentMacros($personId)
        );
    }

    protected function authorizedTickets(array $rows)
    {
        $out = array();
        foreach ($rows as $row) {
            $number = isset($row['ticket_number']) ? (string) $row['ticket_number'] : '';
            if ($number === '') {
                continue;
            }

            if ($this->authorization->canAccessTicket($number)) {
                $out[] = $row;
            }
        }

        return $out;
    }

    protected function hydrateFavorites($personId, $itemType)
    {
        $rows = $this->model->listFavorites($personId, $itemType);
        $items = array();

        foreach ($rows as $row) {
            $id = (int) $row['item_id'];
            if ($itemType === 'macro' && $this->people->db->tableExists('cs_macros')) {
                $macro = $this->people->db->table('cs_macros')
                    ->select('id, name')
                    ->where('id', $id)
                    ->get()
                    ->getRowArray();
                if ($macro) {
                    $items[] = $macro;
                }
            }

            if ($itemType === 'saved_view' && $this->people->db->tableExists('cs_saved_views')) {
                $view = $this->people->db->table('cs_saved_views')
                    ->select('id, name')
                    ->where('id', $id)
                    ->get()
                    ->getRowArray();
                if ($view) {
                    $items[] = $view;
                }
            }
        }

        return $items;
    }

    protected function recentMacros($personId)
    {
        $person = $this->people->findPerson($personId);
        $factorId = $person && !empty($person['factor_user_id'])
            ? (string) $person['factor_user_id']
            : '';

        if ($factorId === '' || !$this->people->db->tableExists('cs_macro_usage')) {
            return array();
        }

        return $this->people->db->table('cs_macro_usage u')
            ->select('u.macro_id, m.name, MAX(u.created_at) AS last_used_at')
            ->join('cs_macros m', 'm.id = u.macro_id', 'left')
            ->where('u.actor_user_id', $factorId)
            ->groupBy('u.macro_id, m.name')
            ->orderBy('last_used_at', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();
    }
}
