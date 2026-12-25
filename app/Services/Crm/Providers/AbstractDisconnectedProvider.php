<?php

namespace App\Services\Crm\Providers;

/**
 * Disconnected provider shell — never fakes successful delivery.
 */
abstract class AbstractDisconnectedProvider implements CrmCommunicationProviderInterface
{
    abstract public function key(): string;

    abstract public function displayName(): string;

    public function connectionStatus(array $context): array
    {
        return array(
            'connected' => false,
            'status' => 'Not Connected',
            'account_label' => null,
            'last_error' => 'Provider credentials are not configured.',
        );
    }

    public function sendMessage(array $context, array $conversation, array $messagePayload): array
    {
        return array(
            'ok' => false,
            'external_message_id' => null,
            'provider_status' => 'not_connected',
            'error' => $this->displayName() . ' is not connected. Configure it under CRM Integrations.',
        );
    }

    public function fetchMessages(array $context, array $conversation): array
    {
        return array('ok' => false, 'messages' => array(), 'error' => $this->displayName() . ' is not connected.');
    }

    public function parseInboundWebhook(array $context, array $payload, array $headers = array()): array
    {
        return array('ok' => false, 'conversation' => null, 'message' => null, 'error' => 'Provider not connected.');
    }

    public function verifyWebhook(array $context, array $payload, array $headers = array()): bool
    {
        return false;
    }

    public function getDeliveryStatus(array $context, string $externalMessageId): array
    {
        return array('ok' => false, 'status' => null, 'error' => 'Provider not connected.');
    }

    public function testConnection(array $context): array
    {
        return array(
            'ok' => false,
            'message' => $this->displayName() . ' is Not Connected. Credentials / OAuth are required before live send.',
            'details' => array('status' => 'Not Connected'),
        );
    }
}
