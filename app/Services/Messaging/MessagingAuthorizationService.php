<?php

namespace App\Services\Messaging;

use App\Models\Messaging\MessageModel;

/**
 * Central authorization helper. Conversation membership and brand boundaries
 * are enforced here/model-side rather than in host modules.
 *
 * PHP 7.4 compatible.
 */
class MessagingAuthorizationService
{
    /** @var MessageModel */
    private $messages;

    public function __construct(?MessageModel $messages = null)
    {
        $this->messages = $messages ?: new MessageModel();
    }

    public function canAccessConversation(int $brandId, int $factorUserId, int $conversationId): bool
    {
        return $this->messages->canAccessThread($brandId, $factorUserId, $conversationId);
    }

    public function canSendToConversation(int $brandId, int $factorUserId, int $conversationId): bool
    {
        return $this->messages->canSendInThread($brandId, $factorUserId, $conversationId);
    }
}
