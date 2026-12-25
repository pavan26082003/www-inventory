<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\NotificationModel;
use App\Models\CustomerSupport\ProductivityModel;

/**
 * Event-specific recipient resolution for Build 17.
 *
 * PHP 7.4.33 compatible.
 */
class NotificationRecipientService
{
    /** @var NotificationModel */
    protected $model;

    /** @var ProductivityModel */
    protected $productivity;

    public function __construct()
    {
        $this->model = new NotificationModel();
        $this->productivity = new ProductivityModel();
    }

    /**
     * @param string $eventKey
     * @param array $ticket
     * @param array $context
     * @return array person rows
     */
    public function resolve($eventKey, array $ticket, array $context = array())
    {
        $ids = array();

        switch ((string) $eventKey) {
            case 'ticket.created':
                $ids = $this->assignedOnly($ticket);
                if (empty($ids)) {
                    $ids = $this->teamLead($ticket);
                }
                break;

            case 'ticket.assigned':
                $ids = $this->assignedOnly($ticket);
                break;

            case 'ticket.reassigned':
                $ids = array_merge(
                    $this->assignedOnly($ticket),
                    $this->explicitIds($context, 'previous_person_id')
                );
                break;

            case 'ticket.unassigned':
                $ids = array_merge(
                    $this->explicitIds($context, 'previous_person_id'),
                    $this->teamLead($ticket)
                );
                break;

            case 'ticket.customer_replied':
            case 'ticket.status_changed':
                $ids = array_merge(
                    $this->assignedOnly($ticket),
                    $this->followers($ticket)
                );
                break;

            case 'ticket.agent_replied':
                $ids = $this->followers($ticket);
                break;

            case 'ticket.mentioned':
                $ids = $this->explicitIds($context, 'mentioned_person_ids');
                break;

            case 'ticket.followed':
                $ids = $this->assignedOnly($ticket);
                break;

            case 'sla.at_risk':
                $ids = $this->assignedOnly($ticket);
                break;

            case 'sla.breached':
            case 'escalation.triggered':
                $ids = array_merge(
                    $this->assignedOnly($ticket),
                    $this->teamLead($ticket)
                );
                break;

            case 'csat.low_rating':
                $ids = array_merge(
                    $this->assignedFromContext($ticket, $context),
                    $this->peopleWithPermission('csat.follow_up')
                );
                break;

            case 'kb.review_requested':
                $ids = $this->peopleWithPermission('kb.review');
                break;

            case 'kb.published':
                $ids = $this->authorFromContext($context);
                break;

            case 'automation.failed':
                $ids = $this->peopleWithPermission('notification.admin');
                break;

            case 'automation.send_notification':
                $ids = $this->automationTargets($ticket, $context);
                break;

            default:
                $ids = $this->assignedOnly($ticket);
                break;
        }

        $exclude = array();
        if (!empty($context['exclude_person_id'])) {
            $exclude[] = (int) $context['exclude_person_id'];
        }

        return $this->hydrate($ids, $exclude);
    }

    protected function assignedOnly(array $ticket)
    {
        $personId = isset($ticket['assigned_person_id'])
            ? (int) $ticket['assigned_person_id']
            : 0;

        return $personId > 0 ? array($personId) : array();
    }

    protected function assignedFromContext(array $ticket, array $context)
    {
        if (!empty($context['assigned_agent_id'])) {
            return array((int) $context['assigned_agent_id']);
        }

        return $this->assignedOnly($ticket);
    }

    protected function teamLead(array $ticket)
    {
        $teamId = isset($ticket['team_id']) ? (int) $ticket['team_id'] : 0;
        if ($teamId <= 0 || !$this->model->db->tableExists('cs_teams')) {
            return array();
        }

        $team = $this->model->db->table('cs_teams')
            ->select('team_lead_person_id')
            ->where('id', $teamId)
            ->get()
            ->getRowArray();

        $leadId = $team && !empty($team['team_lead_person_id'])
            ? (int) $team['team_lead_person_id']
            : 0;

        return $leadId > 0 ? array($leadId) : array();
    }

    protected function followers(array $ticket)
    {
        $ticketId = isset($ticket['internal_id'])
            ? (int) $ticket['internal_id']
            : (isset($ticket['id']) ? (int) $ticket['id'] : 0);

        if ($ticketId <= 0) {
            return array();
        }

        return $this->productivity->listFollowerPersonIds($ticketId);
    }

    protected function explicitIds(array $context, $key)
    {
        if ($key === 'mentioned_person_ids' && !empty($context[$key]) && is_array($context[$key])) {
            $ids = array();
            foreach ($context[$key] as $id) {
                $ids[] = (int) $id;
            }
            return $ids;
        }

        if (!empty($context[$key])) {
            return array((int) $context[$key]);
        }

        return array();
    }

    protected function authorFromContext(array $context)
    {
        if (!empty($context['author_person_id'])) {
            return array((int) $context['author_person_id']);
        }

        if (!empty($context['author_factor_user_id'])) {
            $person = $this->model->findPersonByFactorUserId($context['author_factor_user_id']);
            return $person ? array((int) $person['id']) : array();
        }

        return array();
    }

    protected function peopleWithPermission($permissionKey)
    {
        $rows = $this->model->peopleWithPermission($permissionKey, 20);
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }

        return $ids;
    }

    protected function automationTargets(array $ticket, array $context)
    {
        $target = isset($context['recipient']) ? strtolower(trim((string) $context['recipient'])) : 'assigned_agent';
        $ids = array();

        if ($target === 'assigned_agent' || $target === 'assigned') {
            $ids = array_merge($ids, $this->assignedOnly($ticket));
        }

        if ($target === 'assigned_team' || $target === 'team') {
            $ids = array_merge($ids, $this->teamLead($ticket));
        }

        if ($target === 'support_manager' || $target === 'manager') {
            $ids = array_merge($ids, $this->teamLead($ticket), $this->peopleWithPermission('notification.admin'));
        }

        if ($target === 'followers') {
            $ids = array_merge($ids, $this->followers($ticket));
        }

        if ($target === 'specific' && !empty($context['person_id'])) {
            $ids[] = (int) $context['person_id'];
        }

        if (empty($ids)) {
            $ids = $this->assignedOnly($ticket);
        }

        return $ids;
    }

    protected function hydrate(array $ids, array $exclude)
    {
        $unique = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0 || in_array($id, $exclude, true)) {
                continue;
            }
            $unique[$id] = $id;
        }

        $people = array();
        foreach ($unique as $id) {
            $person = $this->model->findPerson($id);
            if ($person) {
                $people[] = $person;
            }
        }

        return $people;
    }
}
