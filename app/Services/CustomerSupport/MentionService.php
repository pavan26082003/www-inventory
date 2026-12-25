<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\NotificationModel;
use App\Models\CustomerSupport\ProductivityModel;

/**
 * Internal-note mentions only. Portal public replies are never parsed.
 *
 * Preferred markup: @{123} next to a visible @Name.
 *
 * PHP 7.4.33 compatible.
 */
class MentionService
{
    /** @var ProductivityModel */
    protected $model;

    /** @var NotificationModel */
    protected $people;

    public function __construct()
    {
        $this->model = new ProductivityModel();
        $this->people = new NotificationModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function search($query, $limit = 12)
    {
        return $this->people->listInternalPeople($limit, $query);
    }

    /**
     * @param string $message
     * @return int[]
     */
    public function extractPersonIds($message)
    {
        $ids = array();
        if (!preg_match_all('/@\{(\d+)\}/', (string) $message, $matches)) {
            return $ids;
        }

        foreach ($matches[1] as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    public function recordAndNotify($ticketNumber, $ticketId, $messageId, array $personIds, $actorPersonId, $actorFactorUserId)
    {
        if (!$this->isReady() || empty($personIds)) {
            return 0;
        }

        $saved = 0;
        foreach ($personIds as $personId) {
            $personId = (int) $personId;
            if ($personId <= 0 || $personId === (int) $actorPersonId) {
                continue;
            }

            if (!$this->people->findPerson($personId)) {
                continue;
            }

            $this->model->insertMention(array(
                'ticket_id' => (int) $ticketId,
                'ticket_number' => (string) $ticketNumber,
                'message_id' => $messageId ? (int) $messageId : null,
                'mentioned_person_id' => $personId,
                'mentioned_by_person_id' => $actorPersonId ? (int) $actorPersonId : null,
                'created_at' => date('Y-m-d H:i:s')
            ));
            $saved++;
        }

        if ($saved > 0) {
            NotificationService::emit(
                'ticket.mentioned',
                (string) $ticketNumber,
                array(
                    'mentioned_person_ids' => $personIds,
                    'message_id' => $messageId,
                    'actor_person_id' => $actorPersonId,
                    'actor_factor_user_id' => $actorFactorUserId,
                    'exclude_person_id' => $actorPersonId,
                    'message' => 'You were mentioned in an Internal Note on ' . $ticketNumber . '.'
                )
            );
        }

        return $saved;
    }
}
